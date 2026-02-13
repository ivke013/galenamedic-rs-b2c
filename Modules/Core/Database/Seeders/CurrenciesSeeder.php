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
            ['code' => 'JPY', 'name' => 'Japanski jen', 'symbol' => '¥', 'decimal_places' => 0, 'is_active' => true, 'sort_order' => 6],
            ['code' => 'CAD', 'name' => 'Kanadski dolar', 'symbol' => 'C$', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 7],
            ['code' => 'CNY', 'name' => 'Kineski juan', 'symbol' => '¥', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 8],
            ['code' => 'AUD', 'name' => 'Australijski dolar', 'symbol' => 'A$', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 9],
            ['code' => 'BAM', 'name' => 'Konvertibilna marka', 'symbol' => 'KM', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 10],
            ['code' => 'MKD', 'name' => 'Makedonski denar', 'symbol' => 'ден', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 11],
            ['code' => 'RON', 'name' => 'Rumunski leu', 'symbol' => 'lei', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 12],
            ['code' => 'BGN', 'name' => 'Bugarski lev', 'symbol' => 'лв', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 13],
            ['code' => 'HUF', 'name' => 'Mađarski forint', 'symbol' => 'Ft', 'decimal_places' => 0, 'is_active' => true, 'sort_order' => 14],
            ['code' => 'PLN', 'name' => 'Poljski zlot', 'symbol' => 'zł', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 15],
            ['code' => 'CZK', 'name' => 'Češka kruna', 'symbol' => 'Kč', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 16],
            ['code' => 'SEK', 'name' => 'Švedska kruna', 'symbol' => 'kr', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 17],
            ['code' => 'NOK', 'name' => 'Norveška kruna', 'symbol' => 'kr', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 18],
            ['code' => 'DKK', 'name' => 'Danska kruna', 'symbol' => 'kr', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 19],
            ['code' => 'TRY', 'name' => 'Turska lira', 'symbol' => '₺', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 20],
            ['code' => 'RUB', 'name' => 'Ruska rublja', 'symbol' => '₽', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 21],
            ['code' => 'UAH', 'name' => 'Ukrajinska hrivna', 'symbol' => '₴', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 22],
            ['code' => 'INR', 'name' => 'Indijska rupija', 'symbol' => '₹', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 30],
            ['code' => 'KRW', 'name' => 'Južnokorejski von', 'symbol' => '₩', 'decimal_places' => 0, 'is_active' => true, 'sort_order' => 31],
            ['code' => 'THB', 'name' => 'Tajlandski bat', 'symbol' => '฿', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 32],
            ['code' => 'SGD', 'name' => 'Singapurski dolar', 'symbol' => 'S$', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 33],
            ['code' => 'HKD', 'name' => 'Hongkonški dolar', 'symbol' => 'HK$', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 34],
            ['code' => 'IDR', 'name' => 'Indonezijska rupija', 'symbol' => 'Rp', 'decimal_places' => 0, 'is_active' => true, 'sort_order' => 35],
            ['code' => 'MYR', 'name' => 'Malezijski ringit', 'symbol' => 'RM', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 36],
            ['code' => 'PHP', 'name' => 'Filipinski peso', 'symbol' => '₱', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 37],
            ['code' => 'VND', 'name' => 'Vijetnamski dong', 'symbol' => '₫', 'decimal_places' => 0, 'is_active' => true, 'sort_order' => 38],
            ['code' => 'AED', 'name' => 'Dirham UAE', 'symbol' => 'د.إ', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 40],
            ['code' => 'SAR', 'name' => 'Saudijski rijal', 'symbol' => '﷼', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 41],
            ['code' => 'ILS', 'name' => 'Izraelski šekel', 'symbol' => '₪', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 42],
            ['code' => 'EGP', 'name' => 'Egipatska funta', 'symbol' => 'E£', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 43],
            ['code' => 'MXN', 'name' => 'Meksički peso', 'symbol' => '$', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 50],
            ['code' => 'BRL', 'name' => 'Brazilski real', 'symbol' => 'R$', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 51],
            ['code' => 'ARS', 'name' => 'Argentinski peso', 'symbol' => '$', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 52],
            ['code' => 'CLP', 'name' => 'Čileanski peso', 'symbol' => '$', 'decimal_places' => 0, 'is_active' => true, 'sort_order' => 53],
            ['code' => 'COP', 'name' => 'Kolumbijski peso', 'symbol' => '$', 'decimal_places' => 0, 'is_active' => true, 'sort_order' => 54],
            ['code' => 'ZAR', 'name' => 'Južnoafrički rand', 'symbol' => 'R', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 60],
            ['code' => 'NGN', 'name' => 'Nigerijska naira', 'symbol' => '₦', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 61],
            ['code' => 'NZD', 'name' => 'Novozelandski dolar', 'symbol' => 'NZ$', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 70],
            ['code' => 'HRK', 'name' => 'Hrvatska kuna', 'symbol' => 'kn', 'decimal_places' => 2, 'is_active' => false, 'sort_order' => 90],
        ];

        foreach ($currencies as $data) {
            Currency::updateOrCreate(
                ['code' => $data['code']],
                $data
            );
        }
    }
}
