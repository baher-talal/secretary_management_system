<?php

namespace App\Http\Controllers;

use App\Models\{ChatMessage, ChatRead, Department, User};
use App\Support\Chat;
use Illuminate\Http\Request;

/** Private chat of each department: one group chat + one-to-one chats between members of the same department. */
class ChatController extends Controller
{
    /** The department whose chat is shown (system admin picks one; everyone else uses his own). */
    private function deptId(Request $r): ?int
    {
        $u = $r->user();
        return $u->isAdmin() ? ($r->integer('department') ?: Department::query()->value('id')) : $u->department_id;
    }

    private function members(Request $r, int $deptId)
    {
        return User::visibleToUser($r->user())->where('users.department_id', $deptId)->where('users.id', '!=', $r->user()->id)->orderBy('name');
    }

    /** peer = 0 → group chat; otherwise the id of a member of the same department. */
    private function peer(Request $r, int $deptId): int
    {
        $peer = (int) $r->input('peer', $r->query('peer', 0));
        if ($peer === 0) return 0;

        abort_if($r->user()->isAdmin(), 403, 'مدير النظام يستخدم المجموعة فقط');
        abort_unless($this->members($r, $deptId)->whereKey($peer)->exists(), 404);
        return $peer;
    }

    private function conversation(int $deptId, int $me, int $peer)
    {
        $q = ChatMessage::withoutGlobalScopes()->where('department_id', $deptId);
        if ($peer === 0) return $q->whereNull('recipient_id');

        return $q->where(fn ($w) => $w
            ->where(fn ($x) => $x->where('sender_id', $me)->where('recipient_id', $peer))
            ->orWhere(fn ($x) => $x->where('sender_id', $peer)->where('recipient_id', $me)));
    }

    private function payload(ChatMessage $m, $user): array
    {
        return [
            'id' => $m->id, 'sender_id' => $m->sender_id, 'sender' => $m->sender?->name, 'body' => $m->body,
            'time' => $m->created_at->format('H:i'), 'date' => $m->created_at->format('Y-m-d'),
            'mine' => $m->sender_id === $user->id,
            'can_delete' => $m->sender_id === $user->id || $user->canDo('chat', 'manage'),
        ];
    }

    public function index(Request $r)
    {
        $deptId = $this->deptId($r);
        abort_unless($deptId, 404);

        return view('chat.index', [
            'department' => Department::findOrFail($deptId),
            'departments' => $r->user()->isAdmin() ? Department::orderBy('name')->get() : collect(),
            'members' => $this->members($r, $deptId)->get(),
            'peer' => $this->peer($r, $deptId),
            'canSend' => $r->user()->canDo('chat', 'send'),
        ]);
    }

    /** Messages newer than "after" + unread counters (polled every few seconds by the chat page). */
    public function poll(Request $r)
    {
        $u = $r->user();
        $deptId = $this->deptId($r);
        abort_unless($deptId, 404);
        $peer = $this->peer($r, $deptId);
        $after = $r->integer('after');

        $q = $this->conversation($deptId, $u->id, $peer)->with('sender');
        $messages = $after > 0
            ? $q->where('id', '>', $after)->orderBy('id')->limit(200)->get()
            : $q->orderByDesc('id')->limit(100)->get()->reverse()->values();

        if ($messages->isNotEmpty() && ! $u->isAdmin()) {
            $maxId = $messages->max('id');
            $read = ChatRead::firstOrCreate(['user_id' => $u->id, 'peer_id' => $peer]);
            if ($maxId > $read->last_read_id) $read->update(['last_read_id' => $maxId]);
        }

        return response()->json([
            'messages' => $messages->map(fn ($m) => $this->payload($m, $u))->values(),
            'unread' => Chat::unread($u, $deptId),
        ]);
    }

    public function send(Request $r)
    {
        $u = $r->user();
        $deptId = $this->deptId($r);
        abort_unless($deptId, 404);
        $d = $r->validate(['body' => 'required|string|max:2000', 'peer' => 'nullable|integer|min:0']);
        $peer = $this->peer($r, $deptId);

        $m = ChatMessage::create([
            'department_id' => $deptId, 'sender_id' => $u->id, 'recipient_id' => $peer ?: null, 'body' => trim($d['body']),
        ]);

        if (! $u->isAdmin()) { // my own message counts as read
            $read = ChatRead::firstOrCreate(['user_id' => $u->id, 'peer_id' => $peer]);
            if ($m->id > $read->last_read_id) $read->update(['last_read_id' => $m->id]);
        }

        return response()->json($this->payload($m->load('sender'), $u), 201);
    }

    public function destroy(Request $r, int $id)
    {
        $u = $r->user();
        $m = ChatMessage::withoutGlobalScopes()->where('department_id', $this->deptId($r))->findOrFail($id);
        abort_unless($m->sender_id === $u->id || $u->canDo('chat', 'manage'), 403);
        $m->delete();

        return response()->json(['ok' => true]);
    }
}
