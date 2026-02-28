<?php

namespace Modules\Cms\Tests\Unit;

use Modules\Cms\App\Models\Menu;
use Modules\Cms\App\Models\MenuItem;
use Modules\Cms\Tests\TestCase;
use Modules\Store\App\Models\Store;

class MenuModelTest extends TestCase
{

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
    }

    public function test_menu_can_be_created(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Main Menu',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('cms_menus', ['location' => 'header', 'name' => 'Main Menu']);
        $this->assertTrue($menu->is_active);
    }

    public function test_menu_with_store(): void
    {
        $store = Store::create([
            'name' => 'Test Store',
            'domain' => 'test.local',
            'code' => 'TST',
            'is_active' => true,
        ]);

        $menu = Menu::create([
            'store_id' => $store->id,
            'location' => 'footer',
            'name' => 'Footer Menu',
            'is_active' => true,
        ]);

        $this->assertNotNull($menu->store);
        $this->assertEquals($store->id, $menu->store_id);
    }

    public function test_menu_has_items_relation(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test Menu',
            'is_active' => true,
        ]);

        MenuItem::create([
            'cms_menu_id' => $menu->id,
            'type' => MenuItem::TYPE_CUSTOM,
            'label' => 'Home',
            'url' => '/',
            'sort_order' => 0,
        ]);

        $this->assertCount(1, $menu->items);
        $this->assertEquals('Home', $menu->items->first()->label);
    }

    public function test_menu_fillable_attributes(): void
    {
        $menu = new Menu;
        $expected = ['store_id', 'location', 'name', 'is_active'];
        $this->assertEquals($expected, $menu->getFillable());
    }

    public function test_menu_casts_is_active_as_boolean(): void
    {
        $menu = Menu::create([
            'location' => 'header',
            'name' => 'Test',
            'is_active' => 1,
        ]);

        $this->assertIsBool($menu->is_active);
        $this->assertTrue($menu->is_active);
    }
}
