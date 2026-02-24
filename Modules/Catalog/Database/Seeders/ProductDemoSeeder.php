<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Store\App\Models\Store;
use Illuminate\Support\Str;

class ProductDemoSeeder extends Seeder
{
    protected array $productModifiers = [
        'Standardni', 'Profesionalni', 'Za kliniku', 'Model A', 'Model B',
        'Premium', 'Bazični', 'Napredni', 'Jednokratni', 'Višekratni',
        'Mali', 'Srednji', 'Veliki', 'Set', 'Komplet',
        'Pojedinačno', 'Za decu', 'Za odrasle', 'Klasik', 'Modern',
    ];

    protected array $opisi = [
        'Profesionalni kvalitet za medicinsku upotrebu. Siguran i pouzdan proizvod.',
        'Namenski dizajniran za specijalizovanu upotrebu. Odgovara standardima kvaliteta.',
        'Pogodan za svakodnevnu upotrebu. Lako se održava i čisti.',
        'Savršen za profesionalnu upotrebu u klinikama i ordinacijama.',
        'Efikasan i pouzdan proizvod proverenog kvaliteta. Preporučuju stručnjaci.',
        'Mek, udoban i prijatan za upotrebu. Dugotrajan i otporan.',
        'Jednostavan za upotrebu. Prati uputstvo proizvođača.',
        'Ekološki i ekonomski isplativ. Višekratna upotreba gde je moguće.',
    ];

    public function run(): void
    {
        $this->call(AttributeSeeder::class);

        $defaultCategory = Category::where('is_default', true)->first();
        if (!$defaultCategory) {
            $this->command->warn('Default category not found. Run CatalogDatabaseSeeder first.');
            return;
        }

        Product::query()->delete();

        $categories = Category::where('is_default', false)
            ->whereHas('stores')
            ->with('stores')
            ->orderBy('id')
            ->get();

        if ($categories->isEmpty()) {
            $categories = Category::where('is_default', false)
                ->with('stores')
                ->orderBy('id')
                ->get();
        }

        if ($categories->isEmpty()) {
            $childCategories = Category::where('parent_id', $defaultCategory->id)->with('stores')->get();
            if ($childCategories->isNotEmpty()) {
                $categories = $childCategories;
            } else {
                $demoCategory = $this->ensureDemoCategoryExists($defaultCategory);
                $categories = collect([$demoCategory]);
            }
        }

        $this->command->info('Found ' . $categories->count() . ' categories for products.');

        $brands = Brand::all();
        $brandIds = $brands->pluck('id')->toArray();
        $attributes = Attribute::with('values')->get()->keyBy('code');

        $fallbackStoreIds = class_exists(Store::class) && \Illuminate\Support\Facades\Schema::hasTable('stores')
            ? (Store::where('is_active', true)->orderBy('id')->get()->isEmpty()
                ? Store::orderBy('id')->pluck('id')->toArray()
                : Store::where('is_active', true)->orderBy('id')->pluck('id')->toArray())
            : [];

        $globalSku = 1;
        $created = 0;

        foreach ($categories as $category) {
            $this->command->getOutput()->write('  Creating products for: ' . $category->name . '... ');
            for ($i = 0; $i < 20; $i++) {
                $this->createProductWithRetry(
                    $category,
                    $i,
                    $globalSku,
                    $brandIds,
                    $attributes,
                    $fallbackStoreIds
                );
                $globalSku++;
                $created++;
            }
            $this->command->info('done.');
        }

        $this->command->info("Created {$created} demo products (20 per category) with categories and stores.");
    }

    protected function createProductWithRetry(
        Category $category,
        int $i,
        int $globalSku,
        array $brandIds,
        $attributes,
        array $fallbackStoreIds
    ): void {
        $maxRetries = 5;
        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            try {
                DB::transaction(function () use ($category, $i, $globalSku, $brandIds, $attributes, $fallbackStoreIds) {
                $modifier = $this->productModifiers[$i];
                $name = $category->name . ' - ' . $modifier;
                $slug = Str::slug($name) . '-' . $globalSku;

                $product = Product::create([
                    'sku' => 'DEMO-' . str_pad($globalSku, 5, '0', STR_PAD_LEFT),
                    'type' => 'simple',
                    'price' => round(rand(150, 2500) + (rand(0, 99) / 100), 2),
                    'vat_rate' => 20,
                    'enabled' => true,
                    'stock_status' => ['in_stock', 'in_stock', 'out_of_stock'][rand(0, 2)],
                    'visibility' => 'catalog_search',
                    'brand_id' => !empty($brandIds) ? $brandIds[array_rand($brandIds)] : null,
                ]);
                $product->update([
                    'name' => $name,
                    'description' => $this->opisi[array_rand($this->opisi)] . ' ' . $name . '.',
                    'short_description' => 'Kvalitetan ' . mb_strtolower($name) . ' za profesionalnu i kućnu upotrebu.',
                    'meta_title' => $name . ' - Kupi online',
                    'meta_description' => 'Naruči ' . $name . ' po najboljim cenama. Brza dostava.',
                ]);

                $product->categories()->attach($category->id, ['position' => $i]);

                $storeIds = $category->stores->pluck('id')->toArray();
                if (empty($storeIds) && !empty($fallbackStoreIds)) {
                    $storeIds = $fallbackStoreIds;
                }
                if (!empty($storeIds)) {
                    $product->stores()->sync($storeIds);
                }
                app(\Modules\Catalog\App\Services\ProductService::class)->syncProductSlugToUrlRewrite($product, $slug);

                $this->attachAttributes($product, $attributes);
                });
                return;
            } catch (QueryException $e) {
                if (str_contains($e->getMessage(), '1213') && $attempt < $maxRetries - 1) {
                    usleep(100000 * ($attempt + 1));
                    continue;
                }
                throw $e;
            }
        }
    }

    protected function attachAttributes(Product $product, $attributes): void
    {
        $pairs = [];
        if ($attributes->has('materijal')) {
            $vals = $attributes['materijal']->values->pluck('value')->toArray();
            $pairs[] = [$attributes['materijal'], $vals[array_rand($vals)]];
        }
        if ($attributes->has('boja')) {
            $vals = $attributes['boja']->values->pluck('value')->toArray();
            $pairs[] = [$attributes['boja'], $vals[array_rand($vals)]];
        }
        if ($attributes->has('velicina')) {
            $vals = $attributes['velicina']->values->pluck('value')->toArray();
            $pairs[] = [$attributes['velicina'], $vals[array_rand($vals)]];
        }
        if ($attributes->has('namena')) {
            $vals = $attributes['namena']->values->pluck('value')->toArray();
            $pairs[] = [$attributes['namena'], $vals[array_rand($vals)]];
        }
        if ($attributes->has('sterilnost')) {
            $vals = $attributes['sterilnost']->values->pluck('value')->toArray();
            $pairs[] = [$attributes['sterilnost'], $vals[array_rand($vals)]];
        }
        if ($attributes->has('tip')) {
            $vals = $attributes['tip']->values->pluck('value')->toArray();
            $pairs[] = [$attributes['tip'], $vals[array_rand($vals)]];
        }
        if ($attributes->has('debljina')) {
            $vals = $attributes['debljina']->values->pluck('value')->toArray();
            $pairs[] = [$attributes['debljina'], $vals[array_rand($vals)]];
        }

        shuffle($pairs);
        $count = rand(2, min(5, count($pairs)));
        $selected = array_slice($pairs, 0, $count);

        foreach ($selected as [$attr, $value]) {
            $product->attributes()->syncWithoutDetaching([$attr->id => ['value' => $value]]);
        }
    }

    protected function ensureDemoCategoryExists(Category $defaultCategory): Category
    {
        $existing = Category::where('parent_id', $defaultCategory->id)
            ->where('name', 'Demo proizvodi')
            ->first();
        if ($existing) {
            return $existing->load('stores');
        }

        $category = Category::create([
            'parent_id' => $defaultCategory->id,
            'name' => 'Demo proizvodi',
            'is_default' => false,
        ]);

        $stores = Store::query()->where('is_active', true)->orderBy('id')->get();
        if ($stores->isEmpty()) {
            $stores = Store::query()->orderBy('id')->get();
        }
        $categoryService = app(CategoryService::class);
        foreach ($stores as $store) {
            $categoryService->attachToStore($category, $store->id, [
                'slug' => 'demo-proizvodi',
                'position' => 0,
            ]);
        }

        $this->command->info('Created demo category "Demo proizvodi" for products.');

        return $category->load('stores');
    }
}
