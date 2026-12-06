<?php

namespace Tests\Feature\Concerns;

use App\Models\{Department, Role, User};

trait Fixtures
{
    private static int $counter = 20000;

    protected Department $deptA;
    protected Department $deptB;

    /** Seeds roles + default department and creates a second department. */
    protected function setUpFixtures(): void
    {
        $this->seed();
        $this->deptA = Department::first();
        $this->deptB = Department::create(['name' => 'إدارة ب']);
    }

    protected function makeUser(string $role = 'employee', ?Department $dept = null, array $attrs = []): User
    {
        $dept ??= $this->deptA;

        $user = User::create(array_merge([
            'name' => $role.' '.uniqid(),
            'employee_number' => (string) (self::$counter++),
            'password' => 'password',
            'role_id' => Role::where('name', $role)->value('id'),
            'department_id' => $role === 'admin' ? null : $dept->id,
        ], $attrs));

        return $user->refresh(); // load DB defaults (notification preferences)
    }
}
