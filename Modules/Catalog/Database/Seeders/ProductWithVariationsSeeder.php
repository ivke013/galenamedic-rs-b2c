<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Store\App\Models\Store;

/**
 * Seeds a single configurable product with size variations (S, M, L, XL).
 * Use: php artisan db:seed --class="Modules\\Catalog\\Database\\Seeders\\ProductWithVariationsSeeder"
 */
class ProductWithVariationsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AttributeSeeder::class);

        $attr = Attribute::where('code', 'velicina')->first();
        if (!$attr) {
            $this->command->error('Attribute "velicina" not found. Run AttributeSeeder first.');
            return;
        }

        $category = Category::where('is_default', false)
            ->whereHas('stores')
            ->with('stores')
            ->first();

        if (!$category) {
            $category = Category::whereHas('stores')->with('stores')->first();
        }

        $storeIds = $category?->stores->pluck('id')->toArray();
        if (empty($storeIds) && class_exists(Store::class)) {
            $storeIds = Store::where('is_active', true)->orderBy('id')->pluck('id')->toArray();
        }
        if (empty($storeIds)) {
            $storeIds = Store::orderBy('id')->limit(1)->pluck('id')->toArray();
        }

        if (empty($storeIds)) {
            $this->command->error('No stores found.');
            return;
        }

        DB::transaction(function () use ($attr, $category, $storeIds) {
            $baseName = 'Majica sa varijacijama veličine';
            $slug = Str::slug($baseName) . '-' . now()->format('YmdHis');
            $sku = 'VAR-' . substr(md5($slug), 0, 8);

            $parent = Product::create([
                'sku' => $sku,
                'type' => Product::TYPE_CONFIGURABLE,
                'parent_id' => null,
                'price' => 999.99,
                'vat_rate' => 20,
                'enabled' => true,
                'stock_status' => 'in_stock',
                'visibility' => 'catalog_search',
            ]);

            $parent->update([
                'name' => $baseName,
                'slug' => $slug,
                'description' => 'Proizvod sa varijacijama veličine S, M, L, XL za test prikaza na storefrontu.',
                'short_description' => 'Testni configurable proizvod.',
                'meta_title' => $baseName . ' - Kupi online',
                'meta_description' => 'Testni proizvod sa varijacijama.',
            ]);

            $parent->categories()->attach($category->id, ['position' => 0]);
            $parent->stores()->sync($storeIds);

            $parent->configurableAttributes()->attach($attr->id, ['position' => 0]);

            $sizes = ['S', 'M', 'L', 'XL'];
            $prices = [899.99, 999.99, 1099.99, 1199.99];

            foreach ($sizes as $i => $size) {
                $childSlug = $slug . '-' . strtolower($size);
                $childSku = $parent->sku . '-' . $size;

                $child = Product::create([
                    'sku' => $childSku,
                    'type' => Product::TYPE_SIMPLE,
                    'parent_id' => $parent->id,
                    'price' => $prices[$i],
                    'vat_rate' => 20,
                    'enabled' => true,
                    'stock_status' => 'in_stock',
                    'visibility' => 'catalog_search',
                ]);

                $child->update([
                    'name' => $baseName . ' - ' . $size,
                    'slug' => $childSlug,
                    'description' => 'Varijanta veličine ' . $size . '.',
                    'short_description' => 'Veličina: ' . $size,
                ]);

                $child->attributes()->syncWithoutDetaching([$attr->id => ['value' => $size]]);

                $parent->configurableChildren()->syncWithoutDetaching([
                    $child->id => ['position' => $i],
                ]);
            }

            $this->command->info("Created configurable product: {$parent->name} (ID: {$parent->id})");
            $this->command->info("Slug: {$parent->slug}");
            $this->command->info('Variations: ' . implode(', ', $sizes));
        });
    }
}
