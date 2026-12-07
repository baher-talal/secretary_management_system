<?php

namespace Tests\Feature;

use App\Models\{AppNotification, Task};
use App\Services\Notifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    public function test_push_creates_an_in_app_notification(): void
    {
        $u = $this->makeUser('employee');
        Notifier::push($u, 'عنوان', 'نص', '/x', 'task');

        $this->assertDatabaseHas('app_notifications', ['user_id' => $u->id, 'title' => 'عنوان', 'read_at' => null]);
    }

    public function test_user_preferences_filter_notification_types(): void
    {
        $u = $this->makeUser('employee', null, ['notify_tasks' => false]);

        Notifier::push($u, 'مهمة', '', null, 'task');
        $this->assertSame(0, AppNotification::count());

        Notifier::push($u, 'موعد', '', null, 'appointment');
        $this->assertSame(1, AppNotification::count());
    }

    public function test_assigning_a_task_notifies_the_assignee(): void
    {
        $sec = $this->makeUser('secretary');
        $emp = $this->makeUser('employee');

        $this->actingAs($sec)->post('/m/tasks', [
            'title' => 'مهمة جديدة', 'priority' => 'low', 'status' => 'todo', 'assigned_to' => $emp->id, 'recurrence' => 'none',
        ])->assertRedirect();

        $this->assertDatabaseHas('app_notifications', ['user_id' => $emp->id, 'title' => 'مهمة جديدة']);
    }

    public function test_poll_open_and_read_all(): void
    {
        $u = $this->makeUser('employee');
        $other = $this->makeUser('employee');
        Notifier::push($u, 'أ', '', '/m/tasks');
        Notifier::push($other, 'ب');

        $res = $this->actingAs($u)->getJson(route('notifications.poll'))->assertOk()->assertJson(['unread' => 1]);
        $this->assertCount(1, $res->json('items'));

        $n = AppNotification::where('user_id', $u->id)->first();
        $this->actingAs($u)->get(route('notifications.open', $n))->assertRedirect('/m/tasks');
        $this->assertNotNull($n->fresh()->read_at);

        $this->actingAs($u)->get(route('notifications.open', AppNotification::where('user_id', $other->id)->first()))->assertForbidden();

        Notifier::push($u, 'ج');
        $this->actingAs($u)->postJson(route('notifications.read-all'))->assertOk();
        $this->actingAs($u)->getJson(route('notifications.poll'))->assertJson(['unread' => 0]);
    }

    public function test_preferences_page_saves(): void
    {
        $u = $this->makeUser('employee');

        $this->actingAs($u)->get(route('profile.notifications'))->assertOk();
        $this->actingAs($u)->put(route('profile.notifications.update'), [
            'notify_sound' => '0', 'notify_visual' => '1', 'notify_appointments' => '1', 'notify_tasks' => '0',
        ])->assertRedirect();

        $u->refresh();
        $this->assertFalse($u->notify_sound);
        $this->assertTrue($u->notify_visual);
        $this->assertFalse($u->notify_tasks);
    }
}
