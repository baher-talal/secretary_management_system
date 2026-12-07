<?php

namespace Tests\Feature;

use App\Models\{ChatMessage, Department};
use App\Support\Chat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function send($user, string $body, int $peer = 0, array $extra = [])
    {
        return $this->actingAs($user)->postJson(route('chat.send'), ['body' => $body, 'peer' => $peer] + $extra);
    }

    private function poll($user, int $peer = 0, int $after = 0, array $extra = [])
    {
        return $this->actingAs($user)->getJson(route('chat.poll', ['peer' => $peer, 'after' => $after] + $extra));
    }

    public function test_group_chat_between_members_of_a_department(): void
    {
        $a = $this->makeUser('employee');
        $b = $this->makeUser('employee');

        $this->send($a, 'صباح الخير يا فريق')->assertCreated()->assertJsonPath('mine', true);

        $this->assertSame(1, Chat::unread($b, $this->deptA->id)['group']);
        $this->assertSame(0, Chat::unread($a, $this->deptA->id)['total']); // my own message is not unread

        $res = $this->poll($b)->assertOk();
        $this->assertSame('صباح الخير يا فريق', $res->json('messages.0.body'));
        $this->assertFalse($res->json('messages.0.mine'));
        $this->assertSame($a->name, $res->json('messages.0.sender'));

        // reading the conversation clears the unread counter
        $this->assertSame(0, $res->json('unread.group'));
        $this->assertSame(0, Chat::unread($b, $this->deptA->id)['total']);
    }

    public function test_poll_returns_only_newer_messages(): void
    {
        $a = $this->makeUser('employee');
        $first = $this->send($a, 'الأولى')->json('id');
        $this->send($a, 'الثانية');

        $res = $this->poll($a, 0, $first);
        $this->assertCount(1, $res->json('messages'));
        $this->assertSame('الثانية', $res->json('messages.0.body'));
    }

    public function test_chat_is_private_to_the_department(): void
    {
        $a = $this->makeUser('employee', $this->deptA);
        $b = $this->makeUser('employee', $this->deptB);

        $this->send($a, 'سر إدارة أ');
        $this->send($b, 'سر إدارة ب');

        $this->assertSame(['سر إدارة أ'], collect($this->poll($a)->json('messages'))->pluck('body')->all());
        $this->assertSame(['سر إدارة ب'], collect($this->poll($b)->json('messages'))->pluck('body')->all());
        $this->assertSame(0, Chat::unread($b, $this->deptB->id)['group']);

        // cannot start a private chat with somebody from another department
        $this->send($a, 'مرحبا', $b->id)->assertNotFound();
        $this->poll($a, $b->id)->assertNotFound();

        // a department page only lists its own members
        $this->actingAs($a)->get('/chat')->assertOk()->assertDontSee($b->name);
    }

    public function test_direct_messages_are_visible_to_the_two_people_only(): void
    {
        $a = $this->makeUser('employee');
        $b = $this->makeUser('employee');
        $c = $this->makeUser('employee');

        $this->send($a, 'رسالة خاصة لبهير', $b->id)->assertCreated();

        $this->assertSame(['رسالة خاصة لبهير'], collect($this->poll($b, $a->id)->json('messages'))->pluck('body')->all());
        $this->assertSame([], $this->poll($c, $a->id)->json('messages'));    // third person sees nothing
        $this->assertSame([], $this->poll($c, 0)->json('messages'));          // and it is not in the group either
        $this->assertSame([], $this->poll($b, 0)->json('messages'));

        $this->assertSame([$a->id => 1], Chat::unread($b, $this->deptA->id)['peers']);
        $this->assertSame(0, Chat::unread($c, $this->deptA->id)['total']);

        $this->poll($b, $a->id); // read it
        $this->assertSame(0, Chat::unread($b, $this->deptA->id)['total']);

        $this->send($b, 'وصلتني', $a->id);
        $this->assertSame(['رسالة خاصة لبهير', 'وصلتني'], collect($this->poll($a, $b->id)->json('messages'))->pluck('body')->all());
    }

    public function test_sending_needs_the_send_permission(): void
    {
        $viewer = $this->makeUser('viewer');   // chat.view only
        $emp = $this->makeUser('employee');
        $this->send($emp, 'مرحبا');

        $this->send($viewer, 'ممنوع')->assertForbidden();
        $this->poll($viewer)->assertOk();
        $this->actingAs($viewer)->get('/chat')->assertOk()->assertSee('لا تملك صلاحية إرسال الرسائل');
    }

    public function test_chat_requires_the_view_permission(): void
    {
        $emp = $this->makeUser('employee', null, ['revoked_permissions' => ['chat.view']]);
        $this->actingAs($emp)->get('/chat')->assertForbidden();
        $this->poll($emp)->assertForbidden();
    }

    public function test_message_validation(): void
    {
        $a = $this->makeUser('employee');

        $this->send($a, '')->assertStatus(422);
        $this->send($a, str_repeat('x', 2001))->assertStatus(422);
        $this->send($a, str_repeat('x', 2000))->assertCreated();
        $this->assertSame(1, ChatMessage::count());
    }

    public function test_message_text_is_stored_as_typed(): void
    {
        $a = $this->makeUser('employee');
        $this->send($a, '<script>alert(1)</script>');

        // the browser renders it with textContent, the server never alters or executes it
        $this->assertSame('<script>alert(1)</script>', $this->poll($a)->json('messages.0.body'));
    }

    public function test_deleting_messages(): void
    {
        $a = $this->makeUser('employee');
        $b = $this->makeUser('employee');
        $sec = $this->makeUser('secretary'); // has chat.manage

        $mine = $this->send($a, 'رسالتي')->json('id');
        $other = $this->send($b, 'رسالة زميلي')->json('id');

        $this->actingAs($a)->deleteJson(route('chat.destroy', $other))->assertForbidden();
        $this->actingAs($a)->deleteJson(route('chat.destroy', $mine))->assertOk();
        $this->assertNull(ChatMessage::withoutGlobalScopes()->find($mine));

        $this->actingAs($sec)->deleteJson(route('chat.destroy', $other))->assertOk();
        $this->assertSame(0, ChatMessage::withoutGlobalScopes()->count());
    }

    public function test_cannot_delete_a_message_of_another_department(): void
    {
        $a = $this->makeUser('employee', $this->deptA);
        $secB = $this->makeUser('secretary', $this->deptB);
        $id = $this->send($a, 'x')->json('id');

        $this->actingAs($secB)->deleteJson(route('chat.destroy', $id))->assertNotFound();
        $this->assertNotNull(ChatMessage::withoutGlobalScopes()->find($id));
    }

    public function test_admin_can_open_any_department_group_but_not_direct_chats(): void
    {
        $admin = $this->makeUser('admin');
        $emp = $this->makeUser('employee', $this->deptB);

        $this->send($emp, 'مرحبا إدارة ب');
        $this->actingAs($admin)->get('/chat?department='.$this->deptB->id)->assertOk()->assertSee($this->deptB->name);

        $this->assertSame(['مرحبا إدارة ب'], collect($this->poll($admin, 0, 0, ['department' => $this->deptB->id])->json('messages'))->pluck('body')->all());

        $this->send($admin, 'من مدير النظام', 0, ['department' => $this->deptB->id])->assertCreated();
        $this->assertDatabaseHas('chat_messages', ['body' => 'من مدير النظام', 'department_id' => $this->deptB->id]);

        $this->poll($admin, $emp->id, 0, ['department' => $this->deptB->id])->assertForbidden();
    }

    public function test_notification_poll_reports_chat_unread_and_latest_message(): void
    {
        $a = $this->makeUser('employee');
        $b = $this->makeUser('employee');
        $this->send($a, 'هل وصلت الملفات؟', $b->id);

        $res = $this->actingAs($b)->getJson(route('notifications.poll'))->assertOk();
        $this->assertSame(1, $res->json('chat_unread'));
        $this->assertSame($a->name, $res->json('chat_latest.from'));
        $this->assertSame('هل وصلت الملفات؟', $res->json('chat_latest.body'));
        $this->assertSame($a->id, $res->json('chat_latest.peer'));

        // nothing for the sender
        $this->assertSame(0, $this->actingAs($a)->getJson(route('notifications.poll'))->json('chat_unread'));

        // chat toasts can be switched off, the counter stays
        $b->update(['notify_chat' => false]);
        $res = $this->actingAs($b)->getJson(route('notifications.poll'));
        $this->assertSame(1, $res->json('chat_unread'));
        $this->assertNull($res->json('chat_latest'));
    }

    public function test_chat_page_lists_department_members_and_group(): void
    {
        $a = $this->makeUser('employee', $this->deptA, ['name' => 'زميل من أ']);
        $me = $this->makeUser('employee', $this->deptA);

        $this->actingAs($me)->get('/chat')->assertOk()->assertSee('زميل من أ')->assertSee('مجموعة '.$this->deptA->name);
        $this->actingAs($me)->get('/chat?peer='.$a->id)->assertOk();
    }

    public function test_chat_preferences_can_be_saved(): void
    {
        $u = $this->makeUser('employee');
        $this->actingAs($u)->put(route('profile.notifications.update'), ['notify_chat' => '0'])->assertRedirect();
        $this->assertFalse($u->fresh()->notify_chat);
    }
}
