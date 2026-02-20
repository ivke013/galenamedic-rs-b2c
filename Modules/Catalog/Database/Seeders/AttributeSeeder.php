<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\AttributeValue;

class AttributeSeeder extends Seeder
{
    public function run(): void
    {
        if (Attribute::count() > 0) {
            $this->command->info('Attributes already exist, skipping AttributeSeeder.');
            return;
        }

        $attributesData = [
            [
                'name' => 'Materijal',
                'code' => 'materijal',
                'type' => 'select',
                'values' => ['Guma', 'Silicone', 'Plastika', 'Metakrilat', 'Neopren', 'EVA pena', 'Lateks', 'Poliester', 'Metal', 'Stakloplastika', 'Poliuretan'],
            ],
            [
                'name' => 'Boja',
                'code' => 'boja',
                'type' => 'select',
                'values' => ['Bela', 'Transparentna', 'Plava', 'Zelena', 'Roze', 'Siva', 'Crna', 'Bež', 'Šarena'],
            ],
            [
                'name' => 'Veličina',
                'code' => 'velicina',
                'type' => 'select',
                'values' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'Univerzalna', 'Jedinstvena'],
            ],
            [
                'name' => 'Dimenzija',
                'code' => 'dimenzija',
                'type' => 'text',
                'values' => ['15x20 cm', '20x30 cm', '30x40 cm', '10x15 cm', '5x10 cm', 'Jednoslojna', 'Dvoslojna', 'Vodoravna', 'Vertikalna'],
            ],
            [
                'name' => 'Namena',
                'code' => 'namena',
                'type' => 'select',
                'values' => ['Jednokratna', 'Višekratna', 'Profesionalna', 'Za kućnu upotrebu', 'Za decu', 'Za odrasle', 'Postoperativna'],
            ],
            [
                'name' => 'Sterilnost',
                'code' => 'sterilnost',
                'type' => 'select',
                'values' => ['Sterilno', 'Nesterilno', 'Za sterilisanje'],
            ],
            [
                'name' => 'Tip',
                'code' => 'tip',
                'type' => 'select',
                'values' => ['Standard', 'Ekstra čvrsta', 'Meka', 'Ortopedska', 'Anatomska', 'Elastična', 'Razvlačiva', 'Sa podlogom'],
            ],
            [
                'name' => 'Debljina',
                'code' => 'debljina',
                'type' => 'select',
                'values' => ['1 cm', '2 cm', '3 cm', '5 mm', '10 mm', 'Srednja', 'Debela', 'Tanka'],
            ],
        ];

        foreach ($attributesData as $idx => $attrData) {
            $attr = Attribute::create([
                'name' => $attrData['name'],
                'code' => $attrData['code'],
                'type' => $attrData['type'],
                'required' => false,
                'system' => false,
                'visible' => true,
                'scope' => 'global',
                'is_filterable' => true,
                'searchable' => true,
            ]);

            if (!empty($attrData['values'])) {
                foreach ($attrData['values'] as $sortOrder => $val) {
                    AttributeValue::create([
                        'attribute_id' => $attr->id,
                        'value' => $val,
                        'sort_order' => $sortOrder,
                    ]);
                }
            }
        }

        $this->command->info('Created ' . count($attributesData) . ' attributes with values.');
    }
}
