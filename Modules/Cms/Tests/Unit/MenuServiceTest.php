<?php

namespace Modules\Cms\Tests\Unit;

use Illuminate\Support\Collection;
use Modules\Cms\App\Models\Menu;
use Modules\Cms\App\Models\MenuItem;
use Modules\Cms\App\Services\MenuService;
use Modules\Cms\Tests\TestCase;
use Modules\Store\App\Models\Store;

class MenuServiceTest extends TestCase
{

    protected MenuService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->service = app(MenuService::class);
    }

    public function test_build_nested_tree_empty(): void
    {
        $result = $this->service->buildNestedTree(collect(), null);
        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(0, $result);
    }

    public function test_build_nested_tree_flat(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => true,
        ]);

        MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Item 1',
            'sort_order' => 0,
        ]);
        MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Item 2',
            'sort_order' => 1,
        ]);

        $items = $menu->items()->orderBy('sort_order')->get()->keyBy('id');
        $result = $this->service->buildNestedTree($items, null);

        $this->assertCount(2, $result);
    }

    public function test_build_nested_tree_with_children(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => true,
        ]);

        $parent = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Parent',
            'sort_order' => 0,
        ]);

        $child = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'parent_id' => $parent->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Child',
            'sort_order' => 0,
        ]);

        $items = $menu->items()->with('children')->orderBy('sort_order')->get()->keyBy('id');
        $result = $this->service->buildNestedTree($items, null);

        $this->assertCount(1, $result);
        $this->assertCount(1, $result->first()->children);
    }

    public function test_resolve_url_custom_type(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => true,
        ]);

        $item = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Link',
            'url' => 'https://example.com',
            'sort_order' => 0,
        ]);

        $url = $this->service->resolveItemUrl($item);
        $this->assertEquals('https://example.com', $url);
    }

    public function test_resolve_url_custom_empty_returns_hash(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => true,
        ]);

        $item = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Link',
            'url' => null,
            'sort_order' => 0,
        ]);

        $url = $this->service->resolveItemUrl($item);
        $this->assertEquals('#', $url);
    }

    public function test_update_menu_items_creates_new_items(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => true,
        ]);

        $items = [
            [
                'label' => 'Item 1',
                'type' => MenuItem::TYPE_CUSTOM,
                'url' => '/one',
            ],
            [
                'label' => 'Item 2',
                'type' => MenuItem::TYPE_CUSTOM,
                'url' => '/two',
            ],
        ];

        $this->service->updateMenuItems($menu->id, $items);

        $menu->refresh();
        $this->assertCount(2, $menu->items);
        $this->assertEquals('Item 1', $menu->items->first()->label);
    }

    public function test_update_menu_items_updates_existing(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => true,
        ]);

        $existing = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Original',
            'url' => '/original',
            'sort_order' => 0,
        ]);

        $items = [
            [
                'id' => (string) $existing->id,
                'label' => 'Updated',
                'type' => MenuItem::TYPE_CUSTOM,
                'url' => '/updated',
            ],
        ];

        $this->service->updateMenuItems($menu->id, $items);

        $existing->refresh();
        $this->assertEquals('Updated', $existing->label);
        $this->assertEquals('/updated', $existing->url);
    }

    public function test_update_menu_items_deletes_removed(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => true,
        ]);

        $keep = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Keep',
            'sort_order' => 0,
        ]);

        $remove = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Remove',
            'sort_order' => 1,
        ]);

        $items = [
            ['id' => (string) $keep->id, 'label' => 'Keep', 'type' => MenuItem::TYPE_CUSTOM],
        ];

        $this->service->updateMenuItems($menu->id, $items);

        $this->assertDatabaseHas('cms_menu_items', ['id' => $keep->id]);
        $this->assertDatabaseMissing('cms_menu_items', ['id' => $remove->id]);
    }

    public function test_get_menu_by_location(): void
    {
        Menu::create([
            'location' => 'header',
            'name' => 'Header Menu',
            'is_active' => true,
        ]);

        $menu = $this->service->getMenuByLocation('header');
        $this->assertNotNull($menu);
        $this->assertEquals('header', $menu->location);
    }

    public function test_get_menu_by_location_returns_null_when_not_found(): void
    {
        $menu = $this->service->getMenuByLocation('nonexistent');
        $this->assertNull($menu);
    }

    public function test_get_menu_by_location_filters_inactive(): void
    {
        Menu::create([
            'location' => 'header',
            'name' => 'Inactive',
            'is_active' => false,
        ]);

        $menu = $this->service->getMenuByLocation('header');
        $this->assertNull($menu);
    }
}
