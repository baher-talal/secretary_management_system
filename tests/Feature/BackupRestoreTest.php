<?php

namespace Tests\Feature;

use App\Models\{Department, Role, Task, User};
use App\Services\Backup;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Uses DatabaseMigrations (no wrapping transaction) because a restore drops and recreates the tables. */
class BackupRestoreTest extends TestCase
{
    use DatabaseMigrations;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->dir = sys_get_temp_dir().'/sec-restore-'.uniqid();
        config(['secretary.backup_path' => $this->dir]);
        $this->seed();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*') ?: [] as $f) @unlink($f);
        @rmdir($this->dir);
        parent::tearDown();
    }

    public function test_restore_brings_back_database_rows_and_files(): void
    {
        $dept = Department::first();
        $emp = User::create(['name' => 'موظف النسخة', 'employee_number' => '4242', 'password' => 'password',
            'role_id' => Role::where('name', 'employee')->value('id'), 'department_id' => $dept->id, 'phone' => '01012345678']);
        Task::create(['title' => "مهمة فيها 'اقتباس' و ; فاصلة \n وسطر جديد", 'assigned_to' => $emp->id, 'department_id' => $dept->id]);
        Storage::disk('local')->put('documents/keep.txt', 'محتوى مهم');

        $zip = Backup::create();

        // damage everything
        User::where('employee_number', '4242')->delete();
        Task::withoutGlobalScopes()->delete();
        Storage::disk('local')->delete('documents/keep.txt');
        Storage::disk('local')->put('documents/new-after-backup.txt', 'x');
        $this->assertDatabaseMissing('users', ['employee_number' => '4242']);

        Backup::restore($zip);

        $user = User::where('employee_number', '4242')->first();
        $this->assertNotNull($user);
        $this->assertSame('01012345678', $user->phone);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $user->password));
        $this->assertSame("مهمة فيها 'اقتباس' و ; فاصلة \n وسطر جديد", Task::withoutGlobalScopes()->first()->title);
        $this->assertSame('محتوى مهم', Storage::disk('local')->get('documents/keep.txt'));
        Storage::disk('local')->assertMissing('documents/new-after-backup.txt'); // files created after the backup are gone

        // unique indexes survived (SQLite keeps them as separate objects)
        $this->expectException(\Illuminate\Database\QueryException::class);
        User::create(['name' => 'مكرر', 'employee_number' => '4242', 'password' => 'password']);
    }

    public function test_artisan_restore(): void
    {
        User::create(['name' => 'قبل', 'employee_number' => '5151', 'password' => 'password']);
        $zip = Backup::create();
        User::where('employee_number', '5151')->delete();

        $this->artisan('secretary:restore', ['file' => basename($zip), '--force' => true])->assertSuccessful();
        $this->assertDatabaseHas('users', ['employee_number' => '5151']);
    }

    public function test_restore_refuses_a_file_that_is_not_a_backup(): void
    {
        $bad = tempnam(sys_get_temp_dir(), 'bad');
        file_put_contents($bad, 'nope');

        $this->expectException(\RuntimeException::class);
        Backup::restore($bad);
    }
}
