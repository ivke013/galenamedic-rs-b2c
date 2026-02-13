<?php

namespace Modules\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Core\App\Entities\Currency;

class CurrenciesSeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            ['code' => 'RSD', 'name' => 'Srpski dinar', 'symbol' => 'дин', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 1],
            ['code' => 'EUR', 'name' => 'Evro', 'symbol' => '€', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 2],
            ['code' => 'USD', 'name' => 'Američki dolar', 'symbol' => '$', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 3],
            ['code' => 'GBP', 'name' => 'Britanska funta', 'symbol' => '£', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 4],
            ['code' => 'CHF', 'name' => 'Švajcarski franak', 'symbol' => 'CHF', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 5],
            ['code' => 'BAM', 'name' => 'Konvertibilna marka', 'symbol' => 'KM', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 10],
            ['code' => 'HRK', 'name' => 'Hrvatska kuna', 'symbol' => 'kn', 'decimal_places' => 2, 'is_active' => false, 'sort_order' => 90],
            ['code' => 'MKD', 'name' => 'Makedonski denar', 'symbol' => 'ден', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 11],
            ['code' => 'RON', 'name' => 'Rumunski leu', 'symbol' => 'lei', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 20],
            ['code' => 'BGN', 'name' => 'Bugarski lev', 'symbol' => 'лв', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 21],
            ['code' => 'HUF', 'name' => 'Mađarski forint', 'symbol' => 'Ft', 'decimal_places' => 0, 'is_active' => true, 'sort_order' => 22],
            ['code' => 'CNY', 'name' => 'Kineski juan', 'symbol' => '¥', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 50],
            ['code' => 'RUB', 'name' => 'Ruska rublja', 'symbol' => '₽', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 51],
            ['code' => 'AUD', 'name' => 'Australijski dolar', 'symbol' => 'A$', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 60],
        ];

        foreach ($currencies as $data) {
            Currency::updateOrCreate(
                ['code' => $data['code']],
                $data
            );
        }
    }
}
