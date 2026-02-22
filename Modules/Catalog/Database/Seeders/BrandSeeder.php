<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\App\Models\Brand;

class BrandSeeder extends Seeder
{
    /**
     * Podrazumevani brend za proizvode bez brenda.
     * Idempotent – sigurno za ponovno pokretanje.
     */
    public function run(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('brands')) {
            return;
        }

        Brand::firstOrCreate(
            ['slug' => 'bez-brenda'],
            [
                'name' => 'Bez brenda',
                'description' => null,
                'status' => 'active',
                'website_url' => null,
            ]
        );
    }
}
