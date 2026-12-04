<?php

namespace App\Http\Controllers\API\App;

use App\Http\Controllers\Controller;
use App\Models\AppDevice;
use App\Models\AppNotification;
use App\Services\Push\Fcm;
use App\Services\Push\Notifier;
use Illuminate\Http\Request;

/**
 * Arifa (notifications) for every app user: register the phone for push,
 * the list of notifications, mark them read, and a test message.
 */
class NotificationsController extends Controller
{
    const PAGE = 50;

    /** Save this phone's Firebase token (called after login and when it changes). */
    public function register(Request $request)
    {
        $data = $request->validate([
            'fcm_token' => ['required', 'string', 'max:255'],
            'platform' => ['nullable', 'in:android,ios'],
            'lang' => ['nullable', 'in:sw,en'],
            'app_version' => ['nullable', 'string', 'max:30'],
        ]);
        $user = $request->user();

        // A token belongs to one phone; if someone else logged in on it, it is ours now.
        AppDevice::updateOrCreate(['fcm_token' => $data['fcm_token']], [
            'user_id' => $user->id,
            'token_id' => optional($user->currentAccessToken())->id,
            'platform' => $data['platform'] ?? 'android',
            'lang' => $data['lang'] ?? 'sw',
            'app_version' => $data['app_version'] ?? null,
            'last_seen_at' => now(),
        ]);

        return ['ok' => true, 'push' => (new Fcm())->enabled()];
    }

    public function unregister(Request $request)
    {
        $data = $request->validate(['fcm_token' => ['required', 'string', 'max:255']]);
        AppDevice::where('user_id', $request->user()->id)->where('fcm_token', $data['fcm_token'])->delete();

        return ['ok' => true];
    }

    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $before = (int) $request->query('before', 0);
        $items = AppNotification::where('user_id', $userId)
            ->when($before > 0, fn ($q) => $q->where('id', '<', $before))
            ->orderByDesc('id')->limit(self::PAGE)->get();

        return [
            'unread' => $this->unread($userId),
            'items' => $items->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'body' => $n->body,
                'data' => $n->data ?? (object) [],
                'read' => $n->read_at !== null,
                'time' => $n->created_at->format('Y-m-d H:i'),
            ])->all(),
            'more' => $items->count() === self::PAGE,
        ];
    }

    public function unreadCount(Request $request)
    {
        return ['unread' => $this->unread($request->user()->id)];
    }

    /** Mark some (ids) or all as read. */
    public function read(Request $request)
    {
        $data = $request->validate(['ids' => ['nullable', 'array', 'max:200'], 'ids.*' => ['integer']]);
        $userId = $request->user()->id;
        AppNotification::where('user_id', $userId)->whereNull('read_at')
            ->when(!empty($data['ids']), fn ($q) => $q->whereIn('id', $data['ids']))
            ->update(['read_at' => now()]);

        return ['unread' => $this->unread($userId)];
    }

    /** "Jaribu arifa": sends one message to the user's own phones. */
    public function test(Request $request)
    {
        $user = $request->user();
        (new Notifier())->send($user, 'test',
            'Test notification / Jaribio la arifa',
            'Notifications work on this phone / Arifa zinafanya kazi kwenye simu hii');

        return [
            'ok' => true,
            'push' => (new Fcm())->enabled(),
            'devices' => AppDevice::where('user_id', $user->id)->count(),
            'unread' => $this->unread($user->id),
        ];
    }

    protected function unread($userId)
    {
        return AppNotification::where('user_id', $userId)->whereNull('read_at')->count();
    }
}
