<?php

namespace Tests\Feature;

use App\Models\{Appointment, Document, Task};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

class DepartmentIsolationTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    public function test_secretary_sees_only_own_department_data(): void
    {
        $secA = $this->makeUser('secretary', $this->deptA);
        $empB = $this->makeUser('employee', $this->deptB, ['name' => 'موظف الإدارة ب']);

        $taskB = Task::create(['title' => 'مهمة سرية ب', 'assigned_to' => $empB->id, 'department_id' => $this->deptB->id]);
        Task::create(['title' => 'مهمة أ', 'assigned_to' => $secA->id, 'department_id' => $this->deptA->id]);

        $this->actingAs($secA)->get('/m/tasks')->assertSee('مهمة أ')->assertDontSee('مهمة سرية ب');
        $this->actingAs($secA)->get('/m/users')->assertDontSee('موظف الإدارة ب');
        $this->actingAs($secA)->get("/m/tasks/{$taskB->id}/edit")->assertNotFound();
        $this->actingAs($secA)->get(route('tasks.show', $taskB))->assertNotFound();
    }

    public function test_secretary_cannot_move_a_record_to_another_department(): void
    {
        $sec = $this->makeUser('secretary', $this->deptA);

        $this->actingAs($sec)->post('/m/tasks', [
            'title' => 'x', 'priority' => 'low', 'status' => 'todo', 'assigned_to' => $sec->id, 'recurrence' => 'none',
            'department_id' => $this->deptB->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', ['title' => 'x', 'department_id' => $this->deptA->id]);
    }

    public function test_documents_are_isolated(): void
    {
        $secA = $this->makeUser('secretary', $this->deptA);
        $ownerB = $this->makeUser('secretary', $this->deptB);
        $docB = Document::create(['title' => 'عقد ب', 'access' => 'public', 'owner_id' => $ownerB->id, 'department_id' => $this->deptB->id]);

        $this->actingAs($secA)->get('/documents')->assertDontSee('عقد ب');
        $this->actingAs($secA)->get(route('documents.show', $docB))->assertNotFound();
    }

    public function test_admin_sees_all_departments(): void
    {
        $admin = $this->makeUser('admin');
        $empB = $this->makeUser('employee', $this->deptB);
        Task::create(['title' => 'مهمة ب', 'assigned_to' => $empB->id, 'department_id' => $this->deptB->id]);

        $this->actingAs($admin)->get('/m/tasks')->assertSee('مهمة ب');
    }

    public function test_employee_sees_only_own_appointments(): void
    {
        $me = $this->makeUser('employee');
        $other = $this->makeUser('employee');
        $base = ['ends_at' => now()->addDay()->addHour(), 'starts_at' => now()->addDay(), 'department_id' => $this->deptA->id];
        Appointment::create($base + ['title' => 'موعدي', 'user_id' => $me->id]);
        Appointment::create($base + ['title' => 'موعد زميلي', 'user_id' => $other->id]);

        $this->actingAs($me)->get('/m/appointments')->assertSee('موعدي')->assertDontSee('موعد زميلي');
    }
}
