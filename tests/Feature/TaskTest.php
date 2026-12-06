<?php

namespace Tests\Feature;

use App\Models\{Task, TaskTemplate};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function task($user, array $attrs = []): Task
    {
        return Task::create($attrs + ['title' => 'مهمة', 'assigned_to' => $user->id, 'department_id' => $this->deptA->id]);
    }

    public function test_completing_a_recurring_task_creates_the_next_one(): void
    {
        $sec = $this->makeUser('secretary');
        $task = $this->task($sec, ['recurrence' => 'weekly', 'due_date' => today()->addDays(2)]);
        Task::create(['title' => 'فرعية', 'parent_id' => $task->id, 'assigned_to' => $sec->id, 'department_id' => $this->deptA->id]);

        $this->actingAs($sec)->post(route('tasks.move', $task), ['status' => 'done'])->assertRedirect();

        $this->assertNotNull($task->fresh()->completed_at);
        $next = Task::whereNull('parent_id')->where('id', '!=', $task->id)->first();
        $this->assertNotNull($next);
        $this->assertSame('todo', $next->status);
        $this->assertSame(today()->addDays(2)->addWeek()->toDateString(), $next->due_date->toDateString());
        $this->assertSame(1, Task::where('parent_id', $next->id)->count());

        // moving it done again must not spawn a duplicate
        $this->actingAs($sec)->post(route('tasks.move', $task), ['status' => 'todo']);
        $this->actingAs($sec)->post(route('tasks.move', $task), ['status' => 'done']);
        $this->assertSame(2, Task::whereNull('parent_id')->count());
    }

    public function test_non_recurring_task_does_not_spawn(): void
    {
        $sec = $this->makeUser('secretary');
        $task = $this->task($sec);

        $this->actingAs($sec)->post(route('tasks.move', $task), ['status' => 'done']);
        $this->assertSame(1, Task::count());
    }

    public function test_kanban_move_via_json(): void
    {
        $sec = $this->makeUser('secretary');
        $task = $this->task($sec);

        $this->actingAs($sec)->postJson(route('tasks.move', $task), ['status' => 'in_progress'])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('in_progress', $task->fresh()->status);

        $this->actingAs($sec)->postJson(route('tasks.move', $task), ['status' => 'bogus'])->assertStatus(422);
    }

    public function test_employee_cannot_open_someone_elses_task(): void
    {
        $me = $this->makeUser('employee');
        $other = $this->makeUser('employee');
        $theirs = $this->task($other);

        $this->actingAs($me)->get(route('tasks.show', $theirs))->assertForbidden();
        $this->actingAs($me)->post(route('tasks.move', $theirs), ['status' => 'done'])->assertForbidden();
    }

    public function test_subtasks_comments_and_toggle(): void
    {
        $sec = $this->makeUser('secretary');
        $task = $this->task($sec);

        $this->actingAs($sec)->post(route('tasks.subtasks.store', $task), ['title' => 'خطوة 1'])->assertRedirect();
        $sub = Task::where('parent_id', $task->id)->first();
        $this->assertSame('todo', $sub->status);

        $this->actingAs($sec)->patch(route('tasks.subtasks.toggle', $sub))->assertRedirect();
        $this->assertSame('done', $sub->fresh()->status);

        $this->actingAs($sec)->post(route('tasks.comments.store', $task), ['body' => 'تعليق'])->assertRedirect();
        $this->assertDatabaseHas('task_comments', ['task_id' => $task->id, 'body' => 'تعليق']);

        $this->actingAs($sec)->get(route('tasks.show', $task))->assertOk()->assertSee('خطوة 1')->assertSee('تعليق');
    }

    public function test_task_from_template_creates_subtasks(): void
    {
        $sec = $this->makeUser('secretary');
        $tpl = TaskTemplate::create(['title' => 'تجهيز اجتماع', 'subtasks' => "حجز القاعة\nإرسال الدعوات\n", 'department_id' => $this->deptA->id]);

        $this->actingAs($sec)->post(route('tasks.from-template'), ['template_id' => $tpl->id, 'assigned_to' => $sec->id])->assertRedirect();

        $task = Task::whereNull('parent_id')->first();
        $this->assertSame('تجهيز اجتماع', $task->title);
        $this->assertSame(2, Task::where('parent_id', $task->id)->count());
    }

    public function test_kanban_board_renders(): void
    {
        $sec = $this->makeUser('secretary');
        $this->task($sec, ['title' => 'مهمة اللوحة']);

        $this->actingAs($sec)->get(route('tasks.board'))->assertOk()->assertSee('مهمة اللوحة');
    }
}
