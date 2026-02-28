<?php

namespace Modules\Cms\Tests\Unit;

use Modules\Cms\App\Models\Menu;
use Modules\Cms\App\Models\MenuItem;
use Modules\Cms\Tests\TestCase;

class MenuItemModelTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
    }

    public function test_menu_item_can_be_created(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test Menu',
            'is_active' => true,
        ]);

        $item = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Home',
            'url' => '/',
            'sort_order' => 0,
        ]);

        $this->assertDatabaseHas('cms_menu_items', ['label' => 'Home']);
        $this->assertEquals($menu->id, $item->cms_menu_id);
        $this->assertEquals(MenuItem::TYPE_CUSTOM, $item->type);
    }

    public function test_menu_item_with_parent(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test Menu',
            'is_active' => true,
        ]);

        $parent = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Parent',
            'url' => '/parent',
            'sort_order' => 0,
        ]);

        $child = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'parent_id' => $parent->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Child',
            'url' => '/parent/child',
            'sort_order' => 0,
        ]);

        $this->assertNotNull($child->parent);
        $this->assertEquals($parent->id, $child->parent_id);
        $this->assertCount(1, $parent->children);
    }

    public function test_menu_item_type_constants(): void
    {
        $this->assertEquals('custom', MenuItem::TYPE_CUSTOM);
        $this->assertEquals('cms_page', MenuItem::TYPE_CMS_PAGE);
        $this->assertEquals('category', MenuItem::TYPE_CATEGORY);
        $this->assertEquals('product', MenuItem::TYPE_PRODUCT);
    }

    public function test_menu_item_belongs_to_menu(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test Menu',
            'is_active' => true,
        ]);

        $item = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Item',
            'sort_order' => 0,
        ]);

        $this->assertNotNull($item->menu);
        $this->assertEquals($menu->id, $item->menu->id);
    }

    public function test_menu_item_casts_booleans(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => true,
        ]);

        $item = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Item',
            'open_in_new_tab' => 1,
            'sort_order' => 0,
        ]);

        $this->assertIsBool($item->open_in_new_tab);
        $this->assertTrue($item->open_in_new_tab);
    }
}
