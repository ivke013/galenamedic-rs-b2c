<?php

namespace Modules\Settings\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\UrlRewriteService;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Feature tests for Settings redirects.
 * Uses RefreshDatabase – runs migrations only on testing DB (b2c_testing).
 */
class RedirectSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertDatabaseConnectionIsTesting();
        Theme::set('admin-default');
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);

        Permission::firstOrCreate(['name' => 'settings.redirects.*', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $role->givePermissionTo('settings.redirects.*');

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    private function assertDatabaseConnectionIsTesting(): void
    {
        $this->assertSame('testing', config('database.default'), 'Tests must use testing DB connection');
    }

    public function test_redirects_index_requires_auth(): void
    {
        $response = $this->get(route('admin.settings.redirects.index'));
        $response->assertRedirect();
    }

    public function test_redirects_index_requires_permission(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('admin.settings.redirects.index'));
        $response->assertForbidden();
    }

    public function test_redirects_index_renders_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.redirects.index'));
        $response->assertOk();
        $response->assertViewIs('settings::redirects.index');
        $response->assertViewHas(['redirects', 'stores', 'filters']);
    }

    public function test_store_creates_redirect(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->post(route('admin.settings.redirects.store'), [
            'from_path' => 'old-url',
            'to_path' => 'new-url',
            'store_id' => $store->id,
            'redirect_type' => 301,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $urlService = $this->app->make(UrlRewriteService::class);
        $found = $urlService->findByPath('old-url', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(301, $found->redirect_type);
        $this->assertSame('new-url', $found->target_path);
    }

    public function test_store_creates_404_status_rule(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->post(route('admin.settings.redirects.store'), [
            'from_path' => 'dead-link',
            'to_path' => '',
            'store_id' => $store->id,
            'redirect_type' => 404,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $urlService = $this->app->make(UrlRewriteService::class);
        $found = $urlService->findByPath('dead-link', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(404, $found->redirect_type);
    }

    public function test_destroy_deletes_redirect(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('to-remove', 'target', $store->id);
        $row = UrlRewrite::where('request_path', 'to-remove')->first();

        $response = $this->actingAs($this->admin)->delete(route('admin.settings.redirects.destroy', $row->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertNull($urlService->findByPath('to-remove', $store->id));
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.settings.redirects.store'), [
            'from_path' => '',
            'to_path' => 'target',
            'store_id' => Store::first()->id,
            'redirect_type' => 301,
        ]);

        $response->assertSessionHasErrors('from_path');
    }

    public function test_update_validates_required_fields(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('edit-from', 'target', $store->id);
        $row = UrlRewrite::where('request_path', 'edit-from')->first();

        $response = $this->actingAs($this->admin)->put(route('admin.settings.redirects.update', $row->id), [
            'from_path' => '',
            'to_path' => 'target',
            'store_id' => $store->id,
            'redirect_type' => 301,
        ]);

        $response->assertSessionHasErrors('from_path');
    }

    public function test_update_validates_to_path_required_for_301(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('edit-from', 'target', $store->id);
        $row = UrlRewrite::where('request_path', 'edit-from')->first();

        $response = $this->actingAs($this->admin)->put(route('admin.settings.redirects.update', $row->id), [
            'from_path' => 'edit-from-new-path',
            'to_path' => '',
            'store_id' => $store->id,
            'redirect_type' => 301,
        ]);

        $response->assertSessionHasErrors('to_path');
    }

    public function test_store_validates_to_path_required_for_301(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.settings.redirects.store'), [
            'from_path' => 'from',
            'to_path' => '',
            'store_id' => Store::first()->id,
            'redirect_type' => 301,
        ]);

        $response->assertSessionHasErrors('to_path');
    }

    public function test_edit_renders_for_authorized_user(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('edit-me', 'target', $store->id);
        $row = UrlRewrite::where('request_path', 'edit-me')->first();

        $response = $this->actingAs($this->admin)->get(route('admin.settings.redirects.edit', $row->id));
        $response->assertOk();
        $response->assertViewIs('settings::redirects.edit');
        $response->assertViewHas(['redirect', 'stores']);
    }

    public function test_update_modifies_redirect_and_clears_cache(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('original', 'target-a', $store->id);
        $row = UrlRewrite::where('request_path', 'original')->first();

        $response = $this->actingAs($this->admin)->put(route('admin.settings.redirects.update', $row->id), [
            'from_path' => 'updated-path',
            'to_path' => 'target-b',
            'store_id' => $store->id,
            'redirect_type' => 302,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertNull($urlService->findByPath('original', $store->id));
        $found = $urlService->findByPath('updated-path', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(302, $found->redirect_type);
        $this->assertSame('target-b', $found->target_path);
    }

    public function test_create_page_renders_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.redirects.create'));
        $response->assertOk();
        $response->assertViewIs('settings::redirects.create');
        $response->assertViewHas('stores');
    }

    public function test_create_page_requires_auth(): void
    {
        $response = $this->get(route('admin.settings.redirects.create'));
        $response->assertRedirect();
    }

    public function test_create_page_requires_permission(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('admin.settings.redirects.create'));
        $response->assertForbidden();
    }

    public function test_store_redirect_type_302(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->post(route('admin.settings.redirects.store'), [
            'from_path' => 'temp-redirect',
            'to_path' => 'target',
            'store_id' => $store->id,
            'redirect_type' => 302,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $urlService = $this->app->make(UrlRewriteService::class);
        $found = $urlService->findByPath('temp-redirect', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(302, $found->redirect_type);
    }

    public function test_store_redirect_type_410(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->post(route('admin.settings.redirects.store'), [
            'from_path' => 'gone-page',
            'to_path' => '',
            'store_id' => $store->id,
            'redirect_type' => 410,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $urlService = $this->app->make(UrlRewriteService::class);
        $found = $urlService->findByPath('gone-page', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(410, $found->redirect_type);
    }

    public function test_store_validates_invalid_redirect_type(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.settings.redirects.store'), [
            'from_path' => 'from',
            'to_path' => 'to',
            'store_id' => Store::first()->id,
            'redirect_type' => 999,
        ]);

        $response->assertSessionHasErrors('redirect_type');
    }

    public function test_store_validates_invalid_store_id(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.settings.redirects.store'), [
            'from_path' => 'from',
            'to_path' => 'to',
            'store_id' => 999999,
            'redirect_type' => 301,
        ]);

        $response->assertSessionHasErrors('store_id');
    }

    public function test_edit_not_found_redirect(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.redirects.edit', 999999));
        $response->assertRedirect(route('admin.settings.redirects.index'));
        $response->assertSessionHas('error');
    }

    public function test_update_not_found_redirect(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->put(route('admin.settings.redirects.update', 999999), [
            'from_path' => 'updated',
            'to_path' => 'target',
            'store_id' => $store->id,
            'redirect_type' => 301,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_destroy_not_found_redirect(): void
    {
        $response = $this->actingAs($this->admin)->delete(route('admin.settings.redirects.destroy', 999999));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_index_filter_by_store(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->get(route('admin.settings.redirects.index', ['store_id' => $store->id]));
        $response->assertOk();
        $response->assertViewHas('filters');
        $this->assertArrayHasKey('store_id', $response->viewData('filters'));
    }

    public function test_store_redirects_to_index_with_store_filter(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->post(route('admin.settings.redirects.store'), [
            'from_path' => 'new-redirect',
            'to_path' => 'target',
            'store_id' => $store->id,
            'redirect_type' => 301,
        ]);

        $response->assertRedirect(route('admin.settings.redirects.index', ['store_id' => $store->id]));
    }
}
