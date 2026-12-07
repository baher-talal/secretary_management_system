<?php

namespace Tests\Feature;

use App\Models\{Appointment, DocumentCategory, Task, User};
use App\Support\Xlsx;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

class ExcelTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function upload(array $rows, string $sheet = 'Data'): UploadedFile
    {
        $path = Xlsx::write([$sheet => $rows]);
        return new UploadedFile($path, 'import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function import($user, string $module, array $rows, bool $dry = false)
    {
        $this->actingAs($user)->post(route('module.import.store', $module), ['file' => $this->upload($rows)] + ($dry ? ['dry_run' => '1'] : []))->assertRedirect();
        return session('import_result');
    }

    public function test_xlsx_roundtrip_keeps_text_numbers_and_arabic(): void
    {
        $path = Xlsx::write(['ورقة' => [['الاسم', 'الرقم', 'ملاحظة'], ['أحمد <&> "علي"', '0100123456789012345', ''], ['سطر', 12, 3.5]]]);
        $rows = Xlsx::read($path);
        @unlink($path);

        $this->assertSame([1, 2, 3], array_keys($rows));
        $this->assertSame(['الاسم', 'الرقم', 'ملاحظة'], $rows[1]);
        $this->assertSame('أحمد <&> "علي"', $rows[2][0]);
        $this->assertSame('0100123456789012345', $rows[2][1]); // leading zero + 19 digits untouched
        $this->assertSame(['سطر', '12', '3.5'], $rows[3]);
    }

    public function test_xlsx_rejects_files_that_are_not_excel(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, 'not a zip');
        $this->expectException(\RuntimeException::class);
        Xlsx::read($path);
    }

    public function test_export_contains_visible_rows_with_readable_values(): void
    {
        $sec = $this->makeUser('secretary');
        $emp = $this->makeUser('employee', null, ['name' => 'موظف التصدير', 'phone' => '01012345678', 'employee_number' => '777']);
        $this->makeUser('employee', $this->deptB, ['name' => 'موظف إدارة أخرى']);

        $res = $this->actingAs($sec)->get(route('module.export', 'users'))->assertOk();
        $file = $res->baseResponse->getFile()->getPathname();
        $rows = Xlsx::read($file);

        $this->assertSame('رقم الموظف', $rows[1][0]);
        $this->assertNotContains('كلمة المرور', $rows[1]);                // passwords are never exported
        $flat = json_encode($rows, JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('موظف التصدير', $flat);
        $this->assertStringContainsString('01012345678', $flat);
        $this->assertStringNotContainsString('موظف إدارة أخرى', $flat);   // other department is not exported
    }

    public function test_export_follows_the_filters(): void
    {
        $sec = $this->makeUser('secretary');
        $this->makeUser('employee', null, ['name' => 'سامي المطلوب']);
        $this->makeUser('employee', null, ['name' => 'منى المستبعدة']);

        $file = $this->actingAs($sec)->get(route('module.export', ['module' => 'users', 'f_name' => 'سامي']))->baseResponse->getFile()->getPathname();
        $flat = json_encode(Xlsx::read($file), JSON_UNESCAPED_UNICODE);

        $this->assertStringContainsString('سامي المطلوب', $flat);
        $this->assertStringNotContainsString('منى المستبعدة', $flat);
    }

    public function test_template_has_headers_and_instructions_sheet(): void
    {
        $sec = $this->makeUser('secretary');
        $file = $this->actingAs($sec)->get(route('module.template', 'users'))->assertOk()->baseResponse->getFile()->getPathname();

        $this->assertContains('رقم الموظف', Xlsx::read($file)[1]);
        $help = Xlsx::read($file, 'تعليمات');
        $this->assertSame('العمود', $help[1][0]);
        $this->assertGreaterThan(3, count($help));
    }

    public function test_import_creates_and_updates_users_by_employee_number(): void
    {
        $sec = $this->makeUser('secretary');
        $this->makeUser('employee', null, ['employee_number' => '5002', 'name' => 'اسم قديم']);

        $result = $this->import($sec, 'users', [
            ['رقم الموظف', 'الاسم', 'كلمة المرور', 'الدور', 'رقم الموبايل', 'البريد الإلكتروني'],
            ['5001', 'موظف جديد', 'password123', 'موظف', '1012345678', 'New@Test.com'], // Excel dropped the leading zero
            ['5002', 'اسم محدّث', '', '', '', ''],                                       // update, role/password kept
        ]);

        $this->assertSame(1, $result['created']);
        $this->assertSame(1, $result['updated']);
        $this->assertSame([], $result['errors']);

        $new = User::where('employee_number', '5001')->first();
        $this->assertSame('01012345678', $new->phone);
        $this->assertSame('new@test.com', $new->email);
        $this->assertSame($this->deptA->id, $new->department_id);
        $this->assertSame('employee', $new->role->name);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password123', $new->password));

        $upd = User::where('employee_number', '5002')->first();
        $this->assertSame('اسم محدّث', $upd->name);
        $this->assertSame('employee', $upd->role->name);   // untouched
    }

    public function test_import_reports_row_errors_and_saves_the_valid_rows(): void
    {
        $sec = $this->makeUser('secretary');
        $this->makeUser('employee', null, ['phone' => '01011112222']);

        $result = $this->import($sec, 'users', [
            ['رقم الموظف', 'الاسم', 'كلمة المرور', 'الدور', 'رقم الموبايل'],
            ['6001', 'صالح', 'password123', 'موظف', ''],
            ['0123', 'رقم خاطئ', 'password123', 'موظف', ''],              // must start from 1
            ['6003', 'دور غير موجود', 'password123', 'دور وهمي', ''],
            ['6004', 'موبايل مكرر', 'password123', 'موظف', '01011112222'],
            ['6005', 'مدير نظام', 'password123', 'مدير النظام', ''],       // not allowed for a secretary
            ['6006', '', 'password123', 'موظف', ''],                        // name missing
        ]);

        $this->assertSame(1, $result['created']);
        $this->assertCount(5, $result['errors']);
        $this->assertSame([3, 4, 5, 6, 7], array_column($result['errors'], 'row')); // real Excel row numbers
        $this->assertDatabaseHas('users', ['employee_number' => '6001']);
        foreach (['0123', '6003', '6004', '6005', '6006'] as $n) $this->assertDatabaseMissing('users', ['employee_number' => $n]);
    }

    public function test_dry_run_saves_nothing(): void
    {
        $sec = $this->makeUser('secretary');
        $result = $this->import($sec, 'users', [
            ['رقم الموظف', 'الاسم', 'كلمة المرور', 'الدور'],
            ['7001', 'تجريبي', 'password123', 'موظف'],
        ], true);

        $this->assertTrue($result['dry_run']);
        $this->assertSame(1, $result['created']);
        $this->assertDatabaseMissing('users', ['employee_number' => '7001']);
    }

    public function test_import_accepts_field_keys_as_headers_and_ignores_unknown_columns(): void
    {
        $sec = $this->makeUser('secretary');
        $result = $this->import($sec, 'document_categories', [['name', 'عمود غريب'], ['فواتير', 'x']]);

        $this->assertSame(1, $result['created']);
        $this->assertSame(['عمود غريب'], $result['unknown']);
        $this->assertDatabaseHas('document_categories', ['name' => 'فواتير', 'department_id' => $this->deptA->id]);

        // the key column makes a second import an update, not a duplicate
        $again = $this->import($sec, 'document_categories', [['الاسم'], ['فواتير']]);
        $this->assertSame(0, $again['created']);
        $this->assertSame(1, $again['updated']);
        $this->assertSame(1, DocumentCategory::where('name', 'فواتير')->count());
    }

    public function test_import_tasks_resolves_assignee_by_name_or_number_and_dates(): void
    {
        $sec = $this->makeUser('secretary');
        $emp = $this->makeUser('employee', null, ['name' => 'منفّذ المهمة', 'employee_number' => '8001']);

        $result = $this->import($sec, 'tasks', [
            ['العنوان', 'الأولوية', 'الحالة', 'المكلّف', 'تاريخ الاستحقاق', 'التكرار'],
            ['مهمة بالاسم', 'عالية', 'للتنفيذ', 'منفّذ المهمة', '2027-01-15', 'أسبوعي'],
            ['مهمة بالرقم', 'منخفضة', 'جارية', '8001', 46037, 'بدون تكرار'],   // 46037 = 2026-01-15 as an Excel date serial
            ['مهمة بلا مكلّف معروف', 'عالية', 'للتنفيذ', 'شخص مجهول', '', 'بدون تكرار'],
        ]);

        $this->assertSame(2, $result['created']);
        $this->assertCount(1, $result['errors']);
        $a = Task::where('title', 'مهمة بالاسم')->first();
        $this->assertSame($emp->id, $a->assigned_to);
        $this->assertSame('high', $a->priority);
        $this->assertSame('weekly', $a->recurrence);
        $this->assertSame('2027-01-15', $a->due_date->toDateString());
        $this->assertSame('2026-01-15', Task::where('title', 'مهمة بالرقم')->first()->due_date->toDateString());
        $this->assertSame($this->deptA->id, $a->department_id);
    }

    public function test_import_appointments_respects_conflict_rule(): void
    {
        $sec = $this->makeUser('secretary');
        $result = $this->import($sec, 'appointments', [
            ['العنوان', 'البداية', 'النهاية', 'المسؤول', 'تذكير قبل', 'الحالة'],
            ['اجتماع 1', '2027-02-01 10:00', '2027-02-01 11:00', $sec->name, 30, 'مجدول'],
            ['اجتماع متعارض', '2027-02-01 10:30', '2027-02-01 11:30', $sec->name, 30, 'مجدول'],
        ]);

        $this->assertSame(1, $result['created']);
        $this->assertCount(1, $result['errors']);
        $this->assertSame(1, Appointment::count());
    }

    public function test_excel_permissions(): void
    {
        $emp = $this->makeUser('employee');
        $viewer = $this->makeUser('viewer');
        $sec = $this->makeUser('secretary');

        $this->actingAs($emp)->get(route('module.export', 'appointments'))->assertForbidden();
        $this->actingAs($viewer)->get(route('module.import', 'tasks'))->assertForbidden();
        $this->actingAs($sec)->get(route('module.import', 'tasks'))->assertOk();
        $this->actingAs($sec)->get(route('module.export', 'tasks'))->assertOk();

        // a module without the "excel" flag has no export at all
        $this->actingAs($sec)->get('/m/audit_logs/export')->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->get('/m/audit_logs/export')->assertForbidden();
    }

    public function test_extra_permission_gives_export_to_a_single_employee(): void
    {
        $plain = $this->makeUser('employee');
        $special = $this->makeUser('employee', null, ['extra_permissions' => ['appointments.export']]);

        $this->actingAs($plain)->get(route('module.export', 'appointments'))->assertForbidden();
        $this->actingAs($special)->get(route('module.export', 'appointments'))->assertOk();
    }

    public function test_import_rejects_wrong_files(): void
    {
        $sec = $this->makeUser('secretary');
        $bad = UploadedFile::fake()->create('data.csv', 5, 'text/csv');

        $this->actingAs($sec)->post(route('module.import.store', 'users'), ['file' => $bad])->assertSessionHasErrors('file');
        $this->actingAs($sec)->post(route('module.import.store', 'users'), [])->assertSessionHasErrors('file');
    }

    public function test_import_page_and_buttons(): void
    {
        $sec = $this->makeUser('secretary');
        $this->actingAs($sec)->get('/m/users')->assertSee('تصدير Excel')->assertSee('استيراد Excel');
        $this->actingAs($sec)->get('/m/users/import')->assertOk()->assertSee('قالب Excel');

        $emp = $this->makeUser('employee');
        $this->actingAs($emp)->get('/m/appointments')->assertDontSee('استيراد Excel');
    }

    public function test_report_export_is_a_real_xlsx_with_two_sheets(): void
    {
        $sec = $this->makeUser('secretary');
        $emp = $this->makeUser('employee', null, ['name' => 'موظف التقرير']);
        Task::create(['title' => 'م', 'assigned_to' => $emp->id, 'department_id' => $this->deptA->id, 'status' => 'done']);

        $file = $this->actingAs($sec)->get(route('reports.export'))->assertOk()->baseResponse->getFile()->getPathname();
        $perf = Xlsx::read($file, 'أداء الموظفين');
        $this->assertStringContainsString('موظف التقرير', json_encode($perf, JSON_UNESCAPED_UNICODE));
        $this->assertSame('الحالة', Xlsx::read($file, 'الإجماليات')[1][1]);

        $this->actingAs($this->makeUser('viewer'))->get(route('reports.export'))->assertForbidden();
    }
}
