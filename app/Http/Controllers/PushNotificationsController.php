<?php

namespace App\Http\Controllers;

use App\Console\Commands\PushNotify;
use App\Models\AppDevice;
use App\Models\AppNotification;
use App\Models\User;
use App\Services\Push\Fcm;
use App\Services\Push\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Security & Settings → App Notifications (admins only): which phones get
 * push messages, the latest notifications, and a form to send one to the
 * app (a test to yourself, or a message to staff).
 */
class PushNotificationsController extends Controller
{
    const TO_ME = 'me';
    const TO_ADMINS = 'admins';
    const TO_DEVICES = 'devices';
    const TO_USER = 'user';

    public function index()
    {
        $this->onlyAdmins();

        $devices = AppDevice::orderByDesc('last_seen_at')->get();
        $users = User::whereIn('id', $devices->pluck('user_id'))->get()->keyBy('id');
        $recent = AppNotification::orderByDesc('id')->limit(30)->get();
        $names = User::whereIn('id', $recent->pluck('user_id'))->get()->keyBy('id');

        return view('admin.security.notifications', [
            'fcmOn' => (new Fcm())->enabled(),
            'lastRun' => Cache::get(PushNotify::LAST_RUN),
            'devices' => $devices,
            'deviceUsers' => $users,
            'recent' => $recent,
            'names' => $names,
            'staff' => User::where('status', 'Active')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'role']),
        ]);
    }

    public function send(Request $request)
    {
        $this->onlyAdmins();

        $data = $request->validate([
            'to' => 'required|in:me,admins,devices,user',
            'user_id' => 'required_if:to,user|nullable|integer|exists:users,id',
            'title' => 'required|string|max:120',
            'body' => 'required|string|max:500',
        ]);

        $users = $this->recipients($data['to'], $data['user_id'] ?? null);

        return $this->deliver($users, 'portal', trim($data['title']), trim($data['body']));
    }

    // One click: a test message to the admin's own phone(s).
    public function test()
    {
        $this->onlyAdmins();

        return $this->deliver(collect([Auth::user()]), 'test',
            'Test notification / Arifa ya majaribio',
            'Sent from the portal at '.now()->format('H:i').' / Imetumwa kutoka portal saa '.now()->format('H:i'));
    }

    protected function deliver($users, $type, $title, $body)
    {
        if ($users->isEmpty()) {
            return back()->withInput()->with('push_error', 'No one to send to. / Hakuna wa kumtumia.');
        }

        $key = 'portal:'.uniqid('', true);
        $count = (new Notifier())->send($users, $type, $title, $body, ['by' => Auth::id()], $key);
        $phones = AppDevice::whereIn('user_id', $users->pluck('id'))->count();
        $pushed = AppNotification::where('dedupe_key', $key)->where('pushed', true)->count();

        $msg = "Saved for $count user(s) in the app's Arifa list. Pushed to phones: $pushed of $count (phones registered: $phones).";
        if (!(new Fcm())->enabled()) {
            $msg .= ' Push is OFF on this server (FCM_CREDENTIALS) - only the Arifa list got it.';
        }

        return back()->with('push_ok', $msg);
    }

    protected function recipients($to, $userId)
    {
        switch ($to) {
            case self::TO_ME:
                return collect([Auth::user()]);
            case self::TO_ADMINS:
                return Notifier::owners(Auth::user()->company_id);
            case self::TO_DEVICES:
                return User::where('status', 'Active')->whereIn('id', AppDevice::distinct()->pluck('user_id'))->get();
            default:
                return User::where('id', $userId)->where('status', 'Active')->get();
        }
    }

    protected function onlyAdmins()
    {
        abort_unless(Auth::user() && Auth::user()->hasFullAccess(), 403);
    }
}
