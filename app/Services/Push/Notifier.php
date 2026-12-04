<?php

namespace App\Services\Push;

use App\Models\AppDevice;
use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Sends one notification to users: saves it in each user's "Arifa" list and
 * pushes it to their phones. A dedupe key makes sending the same event twice
 * harmless (the second time does nothing).
 *
 * Title and body are "English / Kiswahili"; each phone gets its own language.
 */
class Notifier
{
    protected $fcm;

    public function __construct(?Fcm $fcm = null)
    {
        $this->fcm = $fcm ?? new Fcm();
    }

    /** Active admins (owners): they get the business events. */
    public static function owners($companyId = null)
    {
        return User::where('status', 'Active')
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
            // Company 1 sees every company (same rule as the portal).
            ->when($companyId, fn ($q) => $q->whereIn('company_id', [1, $companyId]))
            ->get();
    }

    /**
     * @param iterable|User $users
     * @return int how many users got it for the first time
     */
    public function send($users, $type, $title, $body, array $data = [], $dedupeKey = null)
    {
        $users = $users instanceof User ? collect([$users]) : collect($users);
        $dedupeKey = $dedupeKey ?? $type.':'.uniqid('', true);
        $data = ['type' => $type] + $data;
        $sent = 0;

        foreach ($users as $user) {
            $note = AppNotification::firstOrCreate(
                ['user_id' => $user->id, 'dedupe_key' => mb_substr($dedupeKey, 0, 120)],
                ['type' => $type, 'title' => mb_substr($title, 0, 255), 'body' => mb_substr($body, 0, 1000), 'data' => $data]
            );
            if (!$note->wasRecentlyCreated) {
                continue;
            }
            $sent++;
            if ($this->push($user->id, $note)) {
                $note->pushed = true;
                $note->save();
            }
        }

        return $sent;
    }

    protected function push($userId, AppNotification $note)
    {
        if (!$this->fcm->enabled()) {
            return false;
        }
        $any = false;
        foreach (AppDevice::where('user_id', $userId)->get() as $device) {
            $sw = $device->lang !== 'en';
            $result = $this->fcm->send(
                $device->fcm_token,
                self::pick($note->title, $sw),
                self::pick($note->body, $sw),
                ($note->data ?? []) + ['id' => $note->id]
            );
            if ($result === Fcm::GONE) {
                $device->delete();
            }
            $any = $any || $result === Fcm::SENT;
        }

        return $any;
    }

    /** "English / Kiswahili" → one language (same rule as the app). */
    public static function pick($text, $swahili)
    {
        $parts = explode(' / ', (string) $text);
        if (count($parts) !== 2) {
            return $text;
        }

        return trim($swahili ? $parts[1] : $parts[0]);
    }

    public static function money($amount)
    {
        return 'TSh '.number_format((float) $amount);
    }
}
