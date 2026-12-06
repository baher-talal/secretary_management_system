<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Support\Chat;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** Polled by the browser: unread counter + latest items (used for the bell, toast and sound). */
    public function poll(Request $r)
    {
        $u = $r->user();
        $q = AppNotification::where('user_id', $u->id);
        $chat = $u->canDo('chat', 'view') ? Chat::unread($u, $u->department_id) : ['total' => 0];

        return response()->json([
            'chat_unread' => $chat['total'],
            'chat_latest' => $u->notify_chat && $chat['total'] > 0 ? Chat::latestIncoming($u, $u->department_id) : null,
            'unread' => (clone $q)->whereNull('read_at')->count(),
            'latest_id' => (int) (clone $q)->max('id'),
            'items' => (clone $q)->latest('id')->limit(10)->get()->map(fn ($n) => [
                'id' => $n->id, 'title' => $n->title, 'body' => $n->body, 'read' => (bool) $n->read_at,
                'url' => route('notifications.open', $n->id), 'time' => $n->created_at->diffForHumans(),
            ]),
        ]);
    }

    public function readAll(Request $r)
    {
        AppNotification::where('user_id', $r->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        return response()->json(['ok' => true]);
    }

    public function open(Request $r, AppNotification $notification)
    {
        abort_unless($notification->user_id === $r->user()->id, 403);
        $notification->update(['read_at' => $notification->read_at ?? now()]);
        return redirect($notification->url ?: route('dashboard'));
    }
}
