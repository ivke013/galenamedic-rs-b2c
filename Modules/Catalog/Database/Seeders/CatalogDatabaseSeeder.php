<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\App\Models\Category;
use Modules\Store\App\Models\Store;

class CatalogDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Category::where('is_default', true)->exists()) {
            return;
        }

        $categorySeeder = new CategorySeeder(app(\Modules\Catalog\App\Services\CategoryService::class));
        $categorySeeder->run();

        if (Category::where('is_default', true)->exists()) {
            return;
        }

        $category = Category::create([
            'name' => 'Default Category',
            'is_default' => true,
        ]);

        $stores = collect();
        if (class_exists(Store::class) && \Illuminate\Support\Facades\Schema::hasTable('stores')) {
            $stores = Store::query()->where('is_active', true)->orderBy('id')->get();
            if ($stores->isEmpty()) {
                $stores = Store::query()->orderBy('id')->get();
            }
        }
        foreach ($stores as $store) {
            $category->stores()->attach($store->id, [
                'is_active' => true,
                'include_in_menu' => true,
                'slug' => 'default-category',
                'position' => 0,
                'display_mode' => Category::DISPLAY_PRODUCTS_AND_PAGE,
                'sort_by' => Category::SORT_POSITION,
            ]);
            if (\Illuminate\Support\Facades\Schema::hasColumn('stores', 'root_category_id')) {
                $store->update(['root_category_id' => $category->id]);
            }
        }
    }
}
