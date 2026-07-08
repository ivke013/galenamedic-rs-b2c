<?php

namespace Modules\Cms\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cms\App\Models\Menu;
use Modules\Cms\App\Models\MenuItem;
use Modules\Store\App\Models\Store;

/**
 * Seeds main-menu and footer-menu for the default store.
 * main-menu always gets a Home item.
 */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $store = Store::where('is_default', true)->first() ?? Store::first();
        if (! $store) {
            return;
        }

        $menus = [
            [
                'location' => 'main-menu',
                'name' => 'Main menu',
            ],
            [
                'location' => 'footer-menu',
                'name' => 'Footer menu',
            ],
        ];

        foreach ($menus as $attrs) {
            Menu::firstOrCreate(
                [
                    'store_id' => $store->id,
                    'location' => $attrs['location'],
                ],
                [
                    'name' => $attrs['name'],
                    'is_active' => true,
                ]
            );
        }

        $mainMenu = Menu::where('store_id', $store->id)->where('location', 'main-menu')->first();
        if ($mainMenu && ! $mainMenu->items()->where('label', 'Home')->exists()) {
            MenuItem::create([
                'cms_menu_id' => $mainMenu->id,
                'parent_id' => null,
                'sort_order' => 0,
                'type' => MenuItem::TYPE_CUSTOM,
                'label' => 'Home',
                'url' => '/',
                'entity_id' => null,
                'entity_type' => null,
                'open_in_new_tab' => false,
            ]);
        }
    }
}
