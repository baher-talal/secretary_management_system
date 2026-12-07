<?php

namespace Tests\Feature;

use App\Models\Department;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

class UserFilterAndDepartmentTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        $this->deptA->update(['building' => 'A', 'floor' => 1, 'room' => '101']);
        $this->deptB->update(['building' => 'B', 'floor' => 3, 'room' => '305']);
    }

    private function seedUsers(): void
    {
        $this->makeUser('employee', $this->deptA, ['name' => 'أحمد علي', 'employee_number' => '11584', 'phone' => '0100']);
        $this->makeUser('employee', $this->deptA, ['name' => 'منى سعيد', 'employee_number' => '11600']);
        $this->makeUser('supervisor', $this->deptB, ['name' => 'خالد حسن', 'employee_number' => '22001']);
    }

    public function test_filter_by_name_and_employee_number(): void
    {
        $admin = $this->makeUser('admin');
        $this->seedUsers();

        $this->actingAs($admin)->get('/m/users?f_name='.urlencode('أحمد'))->assertSee('11584')->assertDontSee('11600')->assertDontSee('22001');
        $this->actingAs($admin)->get('/m/users?f_employee_number=116')->assertSee('منى سعيد')->assertDontSee('أحمد علي');
    }

    public function test_filter_by_department_role_building_floor_room(): void
    {
        $admin = $this->makeUser('admin');
        $this->seedUsers();

        $this->actingAs($admin)->get('/m/users?f_department_id='.$this->deptB->id)->assertSee('خالد حسن')->assertDontSee('أحمد علي');
        $this->actingAs($admin)->get('/m/users?f_building=A')->assertSee('أحمد علي')->assertDontSee('خالد حسن');
        $this->actingAs($admin)->get('/m/users?f_floor=3')->assertSee('خالد حسن')->assertDontSee('منى سعيد');
        $this->actingAs($admin)->get('/m/users?f_room=305')->assertSee('خالد حسن')->assertDontSee('أحمد علي');
        $this->actingAs($admin)->get('/m/users?f_role_id='.\App\Models\Role::where('name', 'supervisor')->value('id'))->assertSee('خالد حسن')->assertDontSee('أحمد علي');
    }

    public function test_secretary_filter_stays_inside_her_department(): void
    {
        $sec = $this->makeUser('secretary', $this->deptA);
        $this->seedUsers();

        $this->actingAs($sec)->get('/m/users?f_name='.urlencode('خالد'))->assertDontSee('22001');
        $this->actingAs($sec)->get('/m/users?f_name='.urlencode('منى'))->assertSee('11600');
    }

    public function test_admin_creates_department_with_location_and_sector(): void
    {
        $admin = $this->makeUser('admin');
        $sector = \App\Models\Sector::create(['code' => 'SEC-HR', 'name' => 'قطاع الموارد البشرية']);

        $this->actingAs($admin)->post('/m/departments', [
            'name' => 'الموارد البشرية', 'building' => 'C', 'floor' => 4, 'room' => '12', 'sector_id' => $sector->id,
        ])->assertRedirect();

        $d = Department::where('name', 'الموارد البشرية')->first();
        $this->assertSame('C', $d->building);
        $this->assertSame(4, $d->floor);
        $this->assertSame('12', $d->room);
        $this->assertSame($sector->id, $d->sector_id);

        $this->actingAs($admin)->post('/m/departments', ['name' => 'بلا قطاع', 'building' => 'A', 'floor' => 0, 'room' => '1']);
        $this->assertNull(Department::where('name', 'بلا قطاع')->first()->sector_id);
    }

    public function test_department_validation(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/m/departments', ['name' => 'x', 'building' => 'Z', 'floor' => 1, 'room' => '1'])->assertSessionHasErrors('building');
        $this->actingAs($admin)->post('/m/departments', ['name' => 'x', 'building' => 'A', 'floor' => -1, 'room' => '1'])->assertSessionHasErrors('floor');
        $this->actingAs($admin)->post('/m/departments', ['name' => 'x', 'building' => 'A', 'floor' => 1])->assertSessionHasErrors('room');
    }

    public function test_attendance_and_qr_are_gone(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get('/m/attendance')->assertNotFound();
        $this->actingAs($admin)->get('/attendance/qr')->assertNotFound();
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('attendances'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('users', 'email'));
    }

    public function test_filter_bar_is_compact_with_collapsed_advanced_filters(): void
    {
        $admin = $this->makeUser('admin');

        $html = $this->actingAs($admin)->get('/m/users')->assertOk()->getContent();
        $this->assertStringContainsString('class="filters"', $html);
        $this->assertStringContainsString('id="advFilters"', $html);
        $this->assertStringContainsString('collapse ', $html);
        $this->assertStringNotContainsString('collapse show', $html);   // closed by default

        // using an advanced filter opens the panel so the user sees why the list is filtered
        $html = $this->actingAs($admin)->get('/m/users?f_building=A')->getContent();
        $this->assertStringContainsString('collapse show', $html);
        $this->assertStringContainsString('مسح', $html);
    }
}
