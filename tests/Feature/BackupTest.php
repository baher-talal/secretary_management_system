<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Backup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        Storage::fake('local');
        $this->dir = sys_get_temp_dir().'/sec-backup-'.uniqid();
        config(['secretary.backup_path' => $this->dir]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*') ?: [] as $f) @unlink($f);
        @rmdir($this->dir);
        parent::tearDown();
    }

    private function names(string $zipPath): array
    {
        $zip = new ZipArchive;
        $zip->open($zipPath);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) $names[] = $zip->getNameIndex($i);
        $zip->close();
        return $names;
    }

    public function test_backup_contains_database_manifest_and_uploaded_files(): void
    {
        Storage::disk('local')->put('documents/a.txt', 'مستند');
        Storage::disk('local')->put('tasks/b.txt', 'مرفق');
        Storage::disk('local')->put('other/ignored.txt', 'x');

        $path = Backup::create();

        $this->assertFileExists($path);
        $this->assertMatchesRegularExpression('/backup-\d{8}-\d{6}\.zip$/', $path);
        $names = $this->names($path);
        $this->assertContains('database.sql', $names);
        $this->assertContains('manifest.json', $names);
        $this->assertContains('files/documents/a.txt', $names);
        $this->assertContains('files/tasks/b.txt', $names);
        $this->assertNotContains('files/other/ignored.txt', $names);

        $zip = new ZipArchive; $zip->open($path);
        $sql = $zip->getFromName('database.sql');
        $this->assertStringContainsString('users', $sql);
        $this->assertStringContainsString('1', $sql); // the seeded admin row
        $this->assertStringNotContainsString('fcm_token', $sql);
        $zip->close();
    }

    public function test_listing_and_pruning(): void
    {
        $path = Backup::create();
        $old = Backup::directory().'/backup-20200101-000000.zip';
        copy($path, $old);
        touch($old, now()->subDays(60)->timestamp);

        $this->assertCount(2, Backup::all());
        $this->assertSame(1, Backup::prune());
        $this->assertFileDoesNotExist($old);
        $this->assertCount(1, Backup::all());
    }

    public function test_backup_names_cannot_escape_the_folder(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get('/backups/evil.zip')->assertNotFound();
        $this->actingAs($admin)->get('/backups/..%2F.env')->assertNotFound();
        $this->actingAs($admin)->delete('/backups/backup-20200101-000000.zip')->assertNotFound(); // does not exist
    }

    public function test_admin_creates_lists_downloads_and_deletes(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/backups')->assertOk()->assertSee('لا توجد نسخ احتياطية بعد');
        $this->actingAs($admin)->post('/backups')->assertRedirect()->assertSessionHas('ok');

        $name = Backup::all()[0]['name'];
        $this->actingAs($admin)->get('/backups')->assertSee($name);
        $this->actingAs($admin)->get('/backups/'.$name)->assertOk()->assertDownload($name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup_created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup_downloaded']);

        $this->actingAs($admin)->delete('/backups/'.$name)->assertRedirect();
        $this->assertCount(0, Backup::all());
    }

    public function test_backups_are_admin_only_unless_granted(): void
    {
        $sec = $this->makeUser('secretary');
        $this->actingAs($sec)->get('/backups')->assertForbidden();
        $this->actingAs($sec)->post('/backups')->assertForbidden();

        $path = Backup::create();
        $name = basename($path);
        $viewer = $this->makeUser('employee', null, ['extra_permissions' => ['backups.view']]);

        $this->actingAs($viewer)->get('/backups')->assertOk()->assertSee($name)->assertDontSee('إنشاء نسخة الآن');
        $this->actingAs($viewer)->post('/backups')->assertForbidden();
        $this->actingAs($viewer)->get('/backups/'.$name)->assertForbidden();
        $this->actingAs($viewer)->delete('/backups/'.$name)->assertForbidden();
    }

    public function test_artisan_backup_command(): void
    {
        $this->artisan('secretary:backup')->assertSuccessful();
        $this->assertCount(1, Backup::all());

        $this->artisan('secretary:restore', ['file' => 'missing.zip', '--force' => true])->assertFailed();
    }
}
