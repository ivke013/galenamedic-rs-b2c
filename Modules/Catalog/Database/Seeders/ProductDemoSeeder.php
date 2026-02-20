<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\AttributeValue;
use Modules\Catalog\App\Models\Brand;
use Modules\Store\App\Models\Store;
use Illuminate\Support\Str;

class ProductDemoSeeder extends Seeder
{
    protected array $medicinskiProizvodi = [
        'Medicinske rukavice nitrilne', 'Medicinske rukavice lateks', 'Maskice za lice jednokratne',
        'Zaštitna brada transparentna', 'Fartuk medicinski nepromočiv', 'Oprema za venepunkciju',
        'Injektori sterilni 5ml', 'Injektori sterilni 10ml', 'Igle za injekciju 21G',
        'Stavke za infuziju', 'Pribor za obvezivanje', 'Kompresi gaze sterilni',
        'Elastični zavoj', 'Lepljive trake medicinske', 'Flasteri za rane',
        'Termometar digitalni', 'Tensiometar digitalni', 'Pulzoksimetar',
        'Stetoskop profesionalni', 'Otopina za dezinfekciju', 'Alkohol za dezinfekciju',
        'Vata medicinska', 'Šprice jednokratne', 'Kapaljke za oči',
        'Maske N95 respiratorne', 'Zaštitne naočare', 'Čepići za uši',
        'Kese za medicinski otpad', 'Krevetna podloga nepromočiva', 'Podloga za pregled',
        'Špatula drvena za grlo', 'Svetiljka za pregled', 'Torakoskop',
        'Otoskop digitalni', 'Sfignomanometar ručni', 'Traka za merenje',
        'Šprice bez igle', 'Kantara urinarna', 'Posuda za uzorke',
        'Epruvete za uzorke krvi', 'Bris za uzimanje uzoraka', 'Kontejneri za transport',
        'Sonde za ispiranje', 'Kateteri urinarni', 'Rukavice za pregled',
        'Podloga za injekcije', 'Plastir za ožiljke', 'Gel za ultrazvuk',
        'Sredstvo za čišćenje ruku', 'Sredstvo za dezinfekciju površina', 'Pokrivač za krevet jednokratni',
    ];

    protected array $ortopedskiProizvodi = [
        'Ortopedska jastučica', 'Podlaga za noge', 'Traka za koleno elastična',
        'Naramenica ortopedska', 'Zglobna proteza za ručni zglob', 'Orteza za skočni zglob',
        'Orteza za koleno', 'Orteza za lakat', 'Orteza za rameni zglob',
        'Korektor držanja', 'Ortopedska potporka za stopalo', 'Plantarni đonovi',
        'Jastučić za sedenje sa rupom', 'Podlaga za leđa', 'Roller za masažu',
        'Elastična traka za vežbanje', 'Gumeni ekspanzioni prstenovi', 'Terapijska loptica',
        'Masazna loptica za stopalo', 'Valjak za vežbe', 'Spona za prste',
        'Uložak za petu gel', 'Uložak za prst', 'Srednji jastučić za koleno',
        'Kolčić za hodanje', 'Štake aluminijumske', 'Štake sa osloncem',
        'Kolica invalidska', 'Hodnik pomoćni', 'Podizač za krevet',
        'Traka za leđa', 'Ortopedska madrac', 'Jastuk za vrat',
        'Zglobni zavoji', 'Zatezna traka za koleno', 'Podmetač za noge',
        'Poluortotična obuća', 'Ortotična obuća za decu', 'Proteza za palac',
        'Bandana za ruku', 'Uložak za ruku', 'Magnetna narukvica',
        'Traka za ramena', 'Pojas za trudnoću', 'Podlaga za trudnoću',
    ];

    protected array $stomatoloskiProizvodi = [
        'Četkica za zube meka', 'Četkica za zube srednja', 'Četkica za zube električna',
        'Zubni konac', 'Vodilica za zubni konac', 'Četkica međuzubna',
        'Ispirač za usta', 'Pasta za zube fluoridna', 'Pasta za zube osetljive desni',
        'Pasta za zube za izbeljivanje', 'Ispirač fluoridni', 'Vosek za ortodonciju',
        'Gutaperka dentalna', 'Špricica za ispiranje', 'Držač za protezu',
        'Sredstvo za čišćenje proteza', 'Sredstvo za lepljenje proteza', 'Zubna proteza pune',
        'Zubna proteza delimična', 'Zubni most keramički', 'Kruna zubna',
        'Implant stomatološki', 'Abutment za implant', 'Šraf za implant',
        'Kompozit za plombiranje', 'Amalgam stomatološki', 'Bris za sušenje',
        'Kuglica vate stomatološka', 'Sonda parodontalna', 'Sonda dentalna',
        'Skalpel dentalni', 'Molete dentalne', 'Burgija za kavitete',
        'Burgija za oblikovanje', 'Burgija za poliranje', 'Polirna glava',
        'Polirna pasta', 'Aparat za čišćenje uzvučno', 'Nožica za parodont',
        'Šprice za primenu pasta', 'Kapica za izbeljivanje', 'Gel za izbeljivanje',
        'Sredstvo za dezinfekciju instrumentata', 'Kontejner za sterilizaciju', 'Zavoj stomatološki',
        'Hemostatska gaza', 'Parotidni blok', 'Anestetik lokalni',
        'Igla za anesteziju', 'Karpula dentalna', 'Aparat za aspiriranje',
    ];

    protected array $materijali = ['Guma', 'Silicone', 'Plastika', 'Metakrilat', 'Neopren', 'EVA pena', 'Lateks', 'Metal', 'Poliester'];
    protected array $boje = ['Bela', 'Transparentna', 'Plava', 'Zelena', 'Roze', 'Siva', 'Crna', 'Bež'];
    protected array $velicine = ['XS', 'S', 'M', 'L', 'XL', 'Univerzalna', 'Jedinstvena'];
    protected array $namene = ['Jednokratna', 'Višekratna', 'Profesionalna', 'Za kućnu upotrebu', 'Za decu', 'Za odrasle', 'Postoperativna'];
    protected array $sterilnosti = ['Sterilno', 'Nesterilno', 'Za sterilisanje'];
    protected array $tipovi = ['Standard', 'Ekstra čvrsta', 'Meka', 'Ortopedska', 'Anatomska', 'Elastična', 'Razvlačiva'];
    protected array $debljine = ['1 cm', '2 cm', '3 cm', '5 mm', '10 mm', 'Srednja', 'Debela', 'Tanka'];

    protected array $opisi = [
        'Profesionalni kvalitet za medicinsku upotrebu. Siguran i pouzdan proizvod.',
        'Namenski dizajniran za ortopedske potrebe. Odgovara standardima kvaliteta.',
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

        $stores = Store::query()->orderBy('id')->get();
        $brands = Brand::all();
        $brandIds = $brands->pluck('id')->toArray();
        $attributes = Attribute::with('values')->get()->keyBy('code');

        // Kreiraj kategorije
        $medicinska = $this->ensureCategory($defaultCategory, 'Medicinski pribor', 'medicinski-pribor', $stores, 1);
        $ortopedska = $this->ensureCategory($defaultCategory, 'Ortopedski pribor', 'ortopedski-pribor', $stores, 2);
        $stomatoloska = $this->ensureCategory($defaultCategory, 'Stomatološki pribor', 'stomatoloski-pribor', $stores, 3);

        $allProducts = array_merge(
            array_map(fn($n) => ['name' => $n, 'cat' => $medicinska], $this->medicinskiProizvodi),
            array_map(fn($n) => ['name' => $n, 'cat' => $ortopedska], $this->ortopedskiProizvodi),
            array_map(fn($n) => ['name' => $n, 'cat' => $stomatoloska], $this->stomatoloskiProizvodi)
        );

        shuffle($allProducts);

        $created = 0;
        $target = 200;

        while ($created < $target) {
            foreach ($allProducts as $idx => $item) {
                if ($created >= $target) break;

                $name = $item['name'];
                $suffix = (int) floor($created / count($allProducts)) + 1;
                $fullName = count($allProducts) < $target ? $name . ' ' . $suffix : $name;
                $slug = Str::slug($fullName) . '-' . ($created + 1);

                $product = Product::create([
                    'name' => ['sr' => $fullName, 'en' => $fullName],
                    'slug' => ['sr' => $slug, 'en' => $slug],
                    'description' => [
                        'sr' => $this->opisi[array_rand($this->opisi)] . ' ' . $fullName . '.',
                        'en' => $this->opisi[array_rand($this->opisi)] . ' ' . $fullName . '.',
                    ],
                    'short_description' => [
                        'sr' => 'Kvalitetan ' . mb_strtolower($fullName) . ' za profesionalnu i kućnu upotrebu.',
                        'en' => 'Quality ' . mb_strtolower($fullName) . ' for professional and home use.',
                    ],
                    'sku' => 'DEMO-' . str_pad($created + 1, 5, '0', STR_PAD_LEFT),
                    'type' => 'simple',
                    'price' => rand(15000, 250000),
                    'vat_rate' => 20,
                    'enabled' => (bool) rand(0, 1),
                    'enabled' => true,
                    'stock_status' => ['in_stock', 'in_stock', 'out_of_stock'][rand(0, 2)],
                    'visibility' => 'catalog_search',
                    'brand_id' => !empty($brandIds) ? $brandIds[array_rand($brandIds)] : null,
                    'meta_title' => ['sr' => $fullName . ' - Kupi online', 'en' => $fullName . ' - Buy online'],
                    'meta_description' => ['sr' => 'Naruči ' . $fullName . ' po najboljim cenama. Brza dostava.', 'en' => 'Order ' . $fullName . ' at best prices. Fast delivery.'],
                ]);

                $product->categories()->attach($item['cat']->id, ['position' => $created]);

                // Dodeli 2-5 atributa
                $this->attachAttributes($product, $attributes);

                $created++;
            }
        }

        $this->command->info("Created {$created} demo products (medical, orthopaedic, dental) with attributes.");
    }

    protected function ensureCategory(Category $parent, string $name, string $slug, $stores, int $position): Category
    {
        $cat = Category::where('parent_id', $parent->id)->where('name', $name)->first();
        if (!$cat) {
            $cat = Category::create(['name' => $name, 'parent_id' => $parent->id, 'is_default' => false]);
            foreach ($stores as $s) {
                $cat->stores()->attach($s->id, [
                    'is_active' => true,
                    'include_in_menu' => true,
                    'slug' => $slug,
                    'position' => $position,
                    'display_mode' => Category::DISPLAY_PRODUCTS_AND_PAGE,
                    'sort_by' => Category::SORT_POSITION,
                ]);
            }
        }
        return $cat;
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
