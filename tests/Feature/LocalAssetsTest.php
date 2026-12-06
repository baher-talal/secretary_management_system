<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\Fixtures;
use Tests\TestCase;

/** The server runs inside the company network: nothing may be loaded from the internet. */
class LocalAssetsTest extends TestCase
{
    use RefreshDatabase, Fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    public function test_pages_load_no_external_css_js_or_fonts(): void
    {
        $admin = $this->makeUser('admin');
        $pages = ['/', '/chat?department='.$this->deptA->id, '/calendar', '/reports', '/tasks/board', '/documents', '/m/users', '/backups', '/profile/notifications'];

        foreach ($pages as $page) {
            $html = $this->actingAs($admin)->get($page)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('#(src|href)=["\']https?://(?!wa\.me)#i', $html, "external resource in $page");
            $this->assertStringNotContainsString('cdn.', $html);
            $this->assertStringNotContainsString('googleapis', $html);
        }

        $this->post('/logout');
        $html = $this->get('/login')->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('#(src|href)=["\']https?://#i', $html);
    }

    public function test_every_local_asset_the_layout_uses_exists(): void
    {
        $admin = $this->makeUser('admin');
        $html = $this->actingAs($admin)->get('/')->getContent();

        preg_match_all('#(?:src|href)="[^"]*?/((?:css|js)/[^"?]+)#', $html, $m);
        $this->assertNotEmpty($m[1]);
        foreach (array_unique($m[1]) as $asset) $this->assertFileExists(public_path($asset), $asset);

        foreach (['css/vendor/bootstrap.rtl.min.css', 'css/vendor/icons.css', 'css/theme.css', 'js/vendor/bootstrap.bundle.min.js', 'js/core.js',
                  'js/notifications.js', 'js/chat.js', 'js/kanban.js', 'js/charts.js', 'js/calendar.js', 'js/theme.js', 'css/app.css'] as $f) {
            $this->assertFileExists(public_path($f), $f);
        }
    }

    public function test_every_icon_used_by_the_views_is_defined(): void
    {
        $css = file_get_contents(public_path('css/vendor/icons.css'));
        $used = [];
        foreach (['resources/views', 'config', 'public/js', 'app'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dir), \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (preg_match_all('/\bbi-([a-z0-9-]+)/', file_get_contents($file->getPathname()), $m)) $used = array_merge($used, $m[1]);
            }
        }
        foreach (array_unique($used) as $icon) $this->assertStringContainsString('.bi-'.$icon.'{', $css, "icon bi-$icon is not defined");
    }

    public function test_charts_render_without_a_library(): void
    {
        $admin = $this->makeUser('admin');
        $html = $this->actingAs($admin)->get('/reports')->getContent();
        $this->assertStringContainsString('data-chart=', $html);
        $this->assertStringNotContainsString('<canvas', $html);
    }

    public function test_buttons_are_flat_and_the_light_vendor_palette_is_gone(): void
    {
        $theme = file_get_contents(public_path('css/theme.css'));
        $this->assertStringContainsString('background-image: none !important', $theme); // no gradients on buttons

        $vendor = file_get_contents(public_path('css/vendor/bootstrap.rtl.min.css'));
        $this->assertStringNotContainsString('#2fa4e7', $vendor);   // the washed-out primary of the original theme
        $this->assertStringContainsString('#0d6efd', $vendor);
    }

    public function test_storage_folders_exist_so_views_can_be_compiled(): void
    {
        foreach (['storage/framework/views', 'storage/framework/cache', 'storage/framework/sessions', 'storage/logs', 'bootstrap/cache'] as $dir) {
            $this->assertDirectoryExists(base_path($dir), $dir);
        }
    }
}
