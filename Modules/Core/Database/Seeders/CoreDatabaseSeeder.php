<?php

namespace Modules\Core\Database\Seeders;

use Illuminate\Database\Seeder;

class CoreDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CurrenciesSeeder::class,
            CountriesSeeder::class,
            UnitsOfMeasureSeeder::class,
        ]);
    }
}
