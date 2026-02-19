<?php

namespace Modules\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Core\App\Entities\UnitOfMeasure;

class UnitsOfMeasureSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            // Weight units - metric system (primary for B2C)
            ['code' => 'kg', 'name' => 'Kilogram', 'symbol' => 'kg', 'type' => 'weight', 'is_active' => true, 'sort_order' => 1],
            ['code' => 'g', 'name' => 'Gram', 'symbol' => 'g', 'type' => 'weight', 'is_active' => true, 'sort_order' => 2],
            ['code' => 'dag', 'name' => 'Dekagram', 'symbol' => 'dag', 'type' => 'weight', 'is_active' => true, 'sort_order' => 3],
            ['code' => 'hg', 'name' => 'Hektogram', 'symbol' => 'hg', 'type' => 'weight', 'is_active' => true, 'sort_order' => 4],
            ['code' => 't', 'name' => 'Tona', 'symbol' => 't', 'type' => 'weight', 'is_active' => true, 'sort_order' => 5],
            
            // Weight units - imperial system
            ['code' => 'lb', 'name' => 'Pound', 'symbol' => 'lb', 'type' => 'weight', 'is_active' => true, 'sort_order' => 10],
            ['code' => 'oz', 'name' => 'Ounce', 'symbol' => 'oz', 'type' => 'weight', 'is_active' => true, 'sort_order' => 11],
        ];

        foreach ($units as $unit) {
            UnitOfMeasure::updateOrCreate(
                ['code' => $unit['code']],
                $unit
            );
        }
    }
}
