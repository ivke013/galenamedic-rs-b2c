<?php

namespace Modules\Cms\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Modules\Cms\App\Models\Menu;
use Modules\Cms\App\Models\MenuItem;
use Modules\Cms\Tests\TestCase;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;

class MenuControllerTest extends TestCase
{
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

    public function test_index_requires_permission(): void
    {
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('cms.admin.menus.index'));

        $response->assertForbidden();
    }

    public function test_index_shows_menus_list(): void
    {
        Menu::create([
            'location' => 'header',
            'name' => 'Main Menu',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('cms.admin.menus.index'));

        $response->assertOk();
        $response->assertSee('Main Menu');
        $response->assertSee('header');
    }

    public function test_create_form_requires_permission(): void
    {
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('cms.admin.menus.create'));

        $response->assertForbidden();
    }

    public function test_create_form_renders(): void
    {
        $response = $this->actingAs($this->admin)->get(route('cms.admin.menus.create'));

        $response->assertOk();
        $response->assertSee(__('cms::cms.create_menu'), false);
    }

    public function test_store_creates_menu(): void
    {
        $response = $this->actingAs($this->admin)->post(route('cms.admin.menus.store'), [
            'location' => 'header',
            'name' => 'New Menu',
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('cms.admin.menus.index'));
        $this->assertDatabaseHas('cms_menus', ['location' => 'header', 'name' => 'New Menu']);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('cms.admin.menus.store'), []);

        $response->assertSessionHasErrors(['location', 'name']);
    }

    public function test_edit_form_shows_menu(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Edit Me',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('cms.admin.menus.edit', $menu));

        $response->assertOk();
        $response->assertSee('Edit Me');
    }

    public function test_edit_form_requires_permission(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => true,
        ]);
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('cms.admin.menus.edit', $menu));

        $response->assertForbidden();
    }

    public function test_update_modifies_menu(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Original',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->put(route('cms.admin.menus.update', $menu), [
            'store_id' => null,
            'location' => 'header',
            'name' => 'Updated',
            'is_active' => 1,
            'items' => [],
        ]);

        $response->assertRedirect(route('cms.admin.menus.edit', ['menu' => $menu, 'saved' => 1]));
        $this->assertDatabaseHas('cms_menus', ['id' => $menu->id, 'name' => 'Updated']);
    }

    public function test_update_saves_menu_items(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->put(route('cms.admin.menus.update', $menu), [
            'store_id' => null,
            'location' => 'header',
            'name' => 'Test',
            'is_active' => 1,
            'items' => [
                [
                    'label' => 'Home',
                    'type' => MenuItem::TYPE_CUSTOM,
                    'url' => '/',
                ],
                [
                    'label' => 'About',
                    'type' => MenuItem::TYPE_CUSTOM,
                    'url' => '/about',
                ],
            ],
        ]);

        $response->assertRedirect(route('cms.admin.menus.edit', ['menu' => $menu, 'saved' => 1]));
        $menu->refresh();
        $this->assertCount(2, $menu->items);
    }

    public function test_destroy_deletes_menu(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'To Delete',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('cms.admin.menus.destroy', $menu));

        $response->assertRedirect(route('cms.admin.menus.index'));
        $this->assertDatabaseMissing('cms_menus', ['id' => $menu->id]);
    }

    public function test_destroy_requires_permission(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => true,
        ]);
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->delete(route('cms.admin.menus.destroy', $menu));

        $response->assertForbidden();
        $this->assertDatabaseHas('cms_menus', ['id' => $menu->id]);
    }
}
