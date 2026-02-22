<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\Brand;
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
            ->orderBy('id')
            ->get();

        $brands = Brand::all();
        $brandIds = $brands->pluck('id')->toArray();
        $attributes = Attribute::with('values')->get()->keyBy('code');

        $globalSku = 1;
        $created = 0;

        foreach ($categories as $category) {
            for ($i = 0; $i < 20; $i++) {
                $modifier = $this->productModifiers[$i];
                $name = $category->name . ' - ' . $modifier;
                $slug = Str::slug($name) . '-' . $globalSku;

                $product = Product::create([
                    'sku' => 'DEMO-' . str_pad($globalSku, 5, '0', STR_PAD_LEFT),
                    'type' => 'simple',
                    'price' => rand(15000, 250000),
                    'vat_rate' => 20,
                    'enabled' => true,
                    'stock_status' => ['in_stock', 'in_stock', 'out_of_stock'][rand(0, 2)],
                    'visibility' => 'catalog_search',
                    'brand_id' => !empty($brandIds) ? $brandIds[array_rand($brandIds)] : null,
                ]);
                $product->update([
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $this->opisi[array_rand($this->opisi)] . ' ' . $name . '.',
                    'short_description' => 'Kvalitetan ' . mb_strtolower($name) . ' za profesionalnu i kućnu upotrebu.',
                    'meta_title' => $name . ' - Kupi online',
                    'meta_description' => 'Naruči ' . $name . ' po najboljim cenama. Brza dostava.',
                ]);

                $product->categories()->attach($category->id, ['position' => $i]);

                $this->attachAttributes($product, $attributes);

                $globalSku++;
                $created++;
            }
        }

        $this->command->info("Created {$created} demo products (20 per category) with attributes.");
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
}
