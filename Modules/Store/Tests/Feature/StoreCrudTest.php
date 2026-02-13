<?php

namespace Modules\Store\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StoreCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Theme::set('admin-default');
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        Store::create([
            'name' => 'Default',
            'domain' => 'localhost',
            'code' => 'DEFAULT',
            'is_active' => true,
            'is_default' => true,
        ]);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    public function test_index_requires_stores_view_permission(): void
    {
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('admin.stores.index'));

        $response->assertForbidden();
    }

    public function test_index_shows_stores_list(): void
    {
        Store::create(['name' => 'Shop', 'domain' => 'shop.local', 'code' => 'S', 'is_active' => true]);

        $response = $this->actingAs($this->admin)->get(route('admin.stores.index'));

        $response->assertOk();
        $response->assertSee('Shop');
        $response->assertSee('shop.local');
    }

    public function test_create_form_requires_stores_create_permission(): void
    {
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('admin.stores.create'));

        $response->assertForbidden();
    }

    public function test_create_form_shows_country_currency_timezone_selects(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.stores.create'));

        $response->assertOk();
        $response->assertSee('store_currency');
        $response->assertSee('store_currency_symbol');
        $response->assertSee('select2');
        $response->assertSee('Europe/Belgrade');
    }

    public function test_edit_form_shows_country_currency_timezone_selects(): void
    {
        $store = Store::create([
            'name' => 'Edit Me',
            'domain' => 'editme.local',
            'code' => 'EM',
            'country' => 'RS',
            'currency' => 'RSD',
            'timezone' => 'Europe/Belgrade',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.stores.edit', $store));

        $response->assertOk();
        $response->assertSee('store_currency');
        $response->assertSee('store_currency_symbol');
    }

    public function test_store_creates_new_store(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.stores.store'), [
            'name' => 'New Store',
            'domain' => 'newstore.local',
            'code' => 'NEW',
            'country' => 'RS',
            'currency' => 'RSD',
            'timezone' => 'Europe/Belgrade',
            'is_active' => 1,
            'is_default' => 0,
        ]);

        $response->assertRedirect(route('admin.stores.index'));
        $this->assertDatabaseHas('stores', ['domain' => 'newstore.local']);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.stores.store'), []);

        $response->assertSessionHasErrors(['name', 'domain']);
    }

    public function test_store_validates_unique_domain(): void
    {
        Store::create(['name' => 'Existing', 'domain' => 'existing.local', 'code' => 'E', 'is_active' => true]);

        $response = $this->actingAs($this->admin)->post(route('admin.stores.store'), [
            'name' => 'Duplicate',
            'domain' => 'existing.local',
            'is_active' => 1,
        ]);

        $response->assertSessionHasErrors(['domain']);
    }

    public function test_update_modifies_store(): void
    {
        $store = Store::create(['name' => 'Original', 'domain' => 'original.local', 'code' => 'O', 'is_active' => true]);

        $response = $this->actingAs($this->admin)->put(route('admin.stores.update', $store), [
            'name' => 'Updated',
            'domain' => 'updated.local',
            'code' => 'O',
            'is_active' => 1,
            'is_default' => 0,
        ]);

        $response->assertRedirect(route('admin.stores.index'));
        $this->assertDatabaseHas('stores', ['domain' => 'updated.local', 'name' => 'Updated']);
    }

    public function test_destroy_deletes_store(): void
    {
        $store = Store::create(['name' => 'ToDelete', 'domain' => 'delete.local', 'code' => 'D', 'is_active' => true]);

        $response = $this->actingAs($this->admin)->delete(route('admin.stores.destroy', $store));

        $response->assertRedirect(route('admin.stores.index'));
        $this->assertDatabaseMissing('stores', ['domain' => 'delete.local']);
    }

    public function test_help_modal_button_visible(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.stores.index'));

        $response->assertOk();
        $response->assertSee('store_help_modal');
    }
}
