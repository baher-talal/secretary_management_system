<?php

namespace Tests\Feature;

use App\Models\{Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function roleId(string $name): int { return Role::where('name', $name)->value('id'); }

    public function test_employee_cannot_open_admin_modules(): void
    {
        $emp = $this->makeUser('employee');
        foreach (['users', 'roles', 'departments', 'audit_logs', 'task_templates', 'shifts'] as $module) {
            $this->actingAs($emp)->get("/m/$module")->assertForbidden();
        }
        $this->actingAs($emp)->get('/reports')->assertForbidden();
    }

    public function test_secretary_manages_users_but_not_roles_or_departments(): void
    {
        $sec = $this->makeUser('secretary');

        $this->actingAs($sec)->get('/m/users')->assertOk();
        $this->actingAs($sec)->get('/m/roles')->assertForbidden();
        $this->actingAs($sec)->get('/m/departments')->assertForbidden();
        $this->actingAs($sec)->get('/m/audit_logs')->assertForbidden();
    }

    public function test_admin_opens_everything(): void
    {
        $admin = $this->makeUser('admin');
        foreach (['roles', 'departments', 'audit_logs', 'users', 'tasks'] as $module) {
            $this->actingAs($admin)->get("/m/$module")->assertOk();
        }
    }

    public function test_roles_are_granular_view_only_role_cannot_write(): void
    {
        $viewer = $this->makeUser('viewer');
        $this->actingAs($viewer)->get('/m/tasks')->assertOk();
        $this->actingAs($viewer)->get('/m/tasks/create')->assertForbidden();
        $this->actingAs($viewer)->post('/m/tasks', ['title' => 'x', 'priority' => 'low', 'status' => 'todo', 'assigned_to' => $viewer->id, 'recurrence' => 'none'])->assertForbidden();
        $this->actingAs($viewer)->get('/documents/create')->assertForbidden();
        $this->actingAs($viewer)->get('/reports')->assertOk();
        $this->actingAs($viewer)->get('/reports/export')->assertForbidden();
    }

    public function test_hr_and_archivist_roles(): void
    {
        $hr = $this->makeUser('hr');
        $this->actingAs($hr)->get('/m/users')->assertOk();
        $this->actingAs($hr)->get('/m/users/create')->assertOk();
        $this->actingAs($hr)->get('/m/tasks')->assertForbidden();

        $arch = $this->makeUser('archivist');
        $this->actingAs($arch)->get('/documents/create')->assertOk();
        $this->actingAs($arch)->get('/m/document_categories')->assertOk();
        $this->actingAs($arch)->get('/m/users')->assertForbidden();
    }

    public function test_extra_permissions_give_one_user_more_than_his_role(): void
    {
        $plain = $this->makeUser('employee');
        $special = $this->makeUser('employee', null, ['extra_permissions' => ['task_templates.view', 'task_templates.create']]);

        $this->actingAs($plain)->get('/m/task_templates')->assertForbidden();
        $this->actingAs($special)->get('/m/task_templates')->assertOk();
        $this->actingAs($special)->get('/m/task_templates/create')->assertOk();
        $this->actingAs($special)->get('/m/shifts')->assertForbidden(); // only what was granted
    }

    public function test_revoked_permissions_take_away_part_of_the_role(): void
    {
        $emp = $this->makeUser('employee', null, ['revoked_permissions' => ['tasks.view']]);
        $this->actingAs($emp)->get('/m/tasks')->assertForbidden();
        $this->actingAs($emp)->get('/m/appointments')->assertOk();
    }

    public function test_secretary_grants_extra_permissions_she_owns_but_not_others(): void
    {
        $sec = $this->makeUser('secretary');
        $base = ['name' => 'x', 'password' => 'password123', 'role_id' => $this->roleId('employee')];

        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '30001', 'extra_permissions' => ['shifts.view']])->assertSessionHasNoErrors();
        $this->assertSame(['shifts.view'], User::where('employee_number', '30001')->first()->extra_permissions);

        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '30002', 'extra_permissions' => ['roles.view']])->assertSessionHasErrors('general');
        $this->assertDatabaseMissing('users', ['employee_number' => '30002']);
    }

    public function test_user_without_permission_cannot_grant_permissions(): void
    {
        $hr = $this->makeUser('hr'); // can create users but has no users.permissions
        $this->actingAs($hr)->post('/m/users', [
            'name' => 'x', 'employee_number' => '30003', 'password' => 'password123', 'role_id' => $this->roleId('employee'),
            'extra_permissions' => ['tasks.delete'],
        ])->assertSessionHasNoErrors();

        $this->assertEmpty(User::where('employee_number', '30003')->first()->extra_permissions);
    }

    public function test_secretary_cannot_create_an_administrator(): void
    {
        $sec = $this->makeUser('secretary');

        $this->actingAs($sec)->post('/m/users', [
            'name' => 'x', 'employee_number' => '30004', 'password' => 'password123', 'role_id' => $this->roleId('admin'),
        ])->assertSessionHasErrors('general');
        $this->assertDatabaseMissing('users', ['employee_number' => '30004']);
    }

    public function test_secretary_cannot_assign_a_role_stronger_than_her_own(): void
    {
        $custom = Role::create(['name' => 'super', 'label' => 'قوي', 'permissions' => ['roles.view', 'tasks.view']]);
        $sec = $this->makeUser('secretary');

        $this->actingAs($sec)->post('/m/users', [
            'name' => 'x', 'employee_number' => '30005', 'password' => 'password123', 'role_id' => $custom->id,
        ])->assertSessionHasErrors('general');
    }

    public function test_secretary_creates_user_inside_own_department(): void
    {
        $sec = $this->makeUser('secretary', $this->deptB);

        $this->actingAs($sec)->post('/m/users', [
            'name' => 'new emp', 'employee_number' => '30006', 'password' => 'password123', 'role_id' => $this->roleId('employee'),
            'department_id' => $this->deptA->id, // must be ignored
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['employee_number' => '30006', 'department_id' => $this->deptB->id]);
    }

    public function test_employee_number_rules(): void
    {
        $sec = $this->makeUser('secretary');
        $this->makeUser('employee', null, ['employee_number' => '40001']);
        $base = ['name' => 'x', 'password' => 'password123', 'role_id' => $this->roleId('employee')];

        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '40001'])->assertSessionHasErrors('employee_number'); // taken
        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => 'abc12'])->assertSessionHasErrors('employee_number');
        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '0123'])->assertSessionHasErrors('employee_number');   // must start from 1
        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '-5'])->assertSessionHasErrors('employee_number');
        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => str_repeat('9', 21)])->assertSessionHasErrors('employee_number');

        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '7'])->assertSessionHasNoErrors();
        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => str_repeat('9', 20)])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['employee_number' => '1']);
    }

    public function test_email_and_phone_are_optional_normalised_and_unique(): void
    {
        $sec = $this->makeUser('secretary');
        $base = ['name' => 'x', 'password' => 'password123', 'role_id' => $this->roleId('employee')];

        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '60001', 'email' => 'Sara@Test.com', 'phone' => '+20 101 234 5678'])->assertSessionHasNoErrors();
        $u = User::where('employee_number', '60001')->first();
        $this->assertSame('sara@test.com', $u->email);
        $this->assertSame('01012345678', $u->phone);

        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '60002', 'email' => 'sara@test.com'])->assertSessionHasErrors('email');
        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '60003', 'phone' => '01012345678'])->assertSessionHasErrors('phone');
        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '60004', 'phone' => '12345678'])->assertSessionHasErrors('phone'); // must start with 0 or +
        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '60005'])->assertSessionHasNoErrors(); // both optional
    }

    public function test_department_manager_rules(): void
    {
        $sec = $this->makeUser('secretary'); // department A (no manager yet)
        $base = ['name' => 'm', 'password' => 'password123', 'role_id' => $this->roleId('manager')];

        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '50001'])->assertSessionHasErrors('general'); // dept has no manager

        $this->deptA->update(['has_manager' => true]);
        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '50001'])->assertSessionHasNoErrors();
        $this->actingAs($sec)->post('/m/users', $base + ['employee_number' => '50002'])->assertSessionHasErrors('general'); // only one
        $this->assertDatabaseMissing('users', ['employee_number' => '50002']);
    }
}
