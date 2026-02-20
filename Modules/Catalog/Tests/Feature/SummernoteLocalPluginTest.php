<?php

namespace Modules\Catalog\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

/**
 * Tests for Summernote local plugin refactor.
 * Verifies that categories and brands use local Summernote assets instead of CDN.
 */
class SummernoteLocalPluginTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Theme::set('admin-default');
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    public function test_categories_index_uses_local_summernote_css(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.categories.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css', $content);
    }

    public function test_categories_index_uses_local_summernote_js(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.categories.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js', $content);
    }

    public function test_categories_index_has_no_cdn_summernote(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.categories.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringNotContainsString('cdn.jsdelivr.net/npm/summernote', $content);
    }

    public function test_brands_create_uses_local_summernote(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.brands.create'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css', $content);
        $this->assertStringContainsString('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js', $content);
    }

    public function test_brands_edit_uses_local_summernote(): void
    {
        $brand = \Modules\Catalog\App\Models\Brand::create([
            'name' => 'Test Brand',
            'slug' => 'test-brand',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('catalog.brands.edit', $brand));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css', $content);
        $this->assertStringContainsString('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js', $content);
    }

    public function test_brands_form_has_no_cdn_summernote(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.brands.create'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringNotContainsString('cdn.jsdelivr.net/npm/summernote', $content);
    }

    public function test_summernote_plugin_files_exist(): void
    {
        $base = public_path('admin-default/assets/plugins/custom/summernote');
        $this->assertFileExists($base . '/summernote-lite.min.css');
        $this->assertFileExists($base . '/summernote-lite.min.js');
        $this->assertDirectoryExists($base . '/font');
    }
}
