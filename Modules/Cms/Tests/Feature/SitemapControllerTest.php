<?php

namespace Modules\Cms\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Feature tests for Sitemap controller (admin.settings.sitemap.*).
 * Uses testing database (sqlite :memory: or configured test DB), not b2c.
 */
class SitemapControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertDatabaseConnectionIsTesting();

        Storage::fake('public');

        Theme::set('admin-default');
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);

        Permission::firstOrCreate(['name' => 'seo.sitemap.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'seo.sitemap.regenerate', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $role->syncPermissions(['seo.sitemap.view', 'seo.sitemap.regenerate']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    private function assertDatabaseConnectionIsTesting(): void
    {
        $this->assertSame('testing', config('database.default'), 'Tests must use testing DB connection');
    }

    public function test_sitemap_index_requires_auth(): void
    {
        $response = $this->get(route('admin.settings.sitemap.index'));

        $response->assertRedirect();
    }

    public function test_sitemap_index_requires_permission(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.settings.sitemap.index'));

        $response->assertForbidden();
    }

    public function test_sitemap_index_renders_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.sitemap.index'));

        $response->assertOk();
        $response->assertViewIs('cms::admin.seo.sitemap.index');
        $response->assertViewHas(['stores', 'sitemaps']);
        $response->assertSee(__('cms::cms.sitemap'), false);
    }

    public function test_sitemap_index_shows_stores(): void
    {
        $store = Store::first();

        $response = $this->actingAs($this->admin)->get(route('admin.settings.sitemap.index'));

        $response->assertOk();
        $response->assertSee($store->name, false);
    }

    public function test_sitemap_regenerate_requires_auth(): void
    {
        $store = Store::first();

        $response = $this->post(route('admin.settings.sitemap.regenerate'), [
            'store_id' => $store->id,
        ]);

        $response->assertRedirect();
    }

    public function test_sitemap_regenerate_requires_permission(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('seo.sitemap.view');
        $store = Store::first();

        $response = $this->actingAs($user)->post(route('admin.settings.sitemap.regenerate'), [
            'store_id' => $store->id,
        ]);

        $response->assertForbidden();
    }

    public function test_sitemap_regenerate_validates_missing_store_id(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.settings.sitemap.regenerate'), [
            'store_id' => '',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_sitemap_regenerate_validates_invalid_store(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.settings.sitemap.regenerate'), [
            'store_id' => 99999,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_sitemap_regenerate_generates_sitemap_and_redirects(): void
    {
        $store = Store::first();

        $response = $this->actingAs($this->admin)->post(route('admin.settings.sitemap.regenerate'), [
            'store_id' => $store->id,
            '_token' => csrf_token(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('sitemap_url');

        $indexFilename = 'sitemap-' . $store->id . '_index.xml';
        $this->assertTrue(Storage::disk('public')->exists($indexFilename));
    }

    public function test_sitemap_regenerate_ajax_requires_auth(): void
    {
        $response = $this->postJson(route('admin.settings.sitemap.regenerate-ajax'));

        $response->assertUnauthorized();
    }

    public function test_sitemap_regenerate_ajax_requires_permission(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('seo.sitemap.view');

        $response = $this->actingAs($user)->postJson(route('admin.settings.sitemap.regenerate-ajax'));

        $response->assertForbidden();
    }

    public function test_sitemap_regenerate_ajax_returns_json_success(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('admin.settings.sitemap.regenerate-ajax'));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);
        $response->assertJsonStructure(['success', 'message']);
    }

    public function test_sitemap_regenerate_ajax_generates_for_all_stores(): void
    {
        $stores = Store::where('is_active', true)->get();
        $this->assertGreaterThan(0, $stores->count());

        $this->actingAs($this->admin)->postJson(route('admin.settings.sitemap.regenerate-ajax'));

        foreach ($stores as $store) {
            $indexFilename = 'sitemap-' . $store->id . '_index.xml';
            $this->assertTrue(Storage::disk('public')->exists($indexFilename), "Sitemap index for store {$store->id} should exist");
        }
    }
}
