<?php

namespace App\Support;

use App\Models\{ChatMessage, ChatRead, User};

class Chat
{
    /** Unread counters of a user inside his department: group chat (key 0) and one-to-one chats (per sender). */
    public static function unread(User $u, ?int $deptId): array
    {
        $empty = ['group' => 0, 'peers' => [], 'total' => 0];
        if (! $deptId || $u->isAdmin()) return $empty;

        $reads = ChatRead::where('user_id', $u->id)->pluck('last_read_id', 'peer_id');
        $base = ChatMessage::withoutGlobalScopes()->where('department_id', $deptId)->where('created_at', '>=', $u->created_at);

        $group = (clone $base)->whereNull('recipient_id')->where('sender_id', '!=', $u->id)->where('id', '>', $reads[0] ?? 0)->count();

        $peers = [];
        foreach ((clone $base)->where('recipient_id', $u->id)->get(['id', 'sender_id']) as $m) {
            if ($m->id > ($reads[$m->sender_id] ?? 0)) $peers[$m->sender_id] = ($peers[$m->sender_id] ?? 0) + 1;
        }

        return ['group' => $group, 'peers' => $peers, 'total' => $group + array_sum($peers)];
    }

    /** Newest message written by somebody else to the group or to this user (used for the toast + sound). */
    public static function latestIncoming(User $u, ?int $deptId): ?array
    {
        if (! $deptId || $u->isAdmin()) return null;

        $m = ChatMessage::withoutGlobalScopes()->with('sender')->where('department_id', $deptId)
            ->where('sender_id', '!=', $u->id)
            ->where(fn ($q) => $q->whereNull('recipient_id')->orWhere('recipient_id', $u->id))
            ->where('created_at', '>=', $u->created_at)->latest('id')->first();

        return $m ? ['id' => $m->id, 'from' => $m->sender?->name, 'body' => mb_substr($m->body, 0, 120), 'peer' => $m->recipient_id ? $m->sender_id : 0] : null;
    }
}
