<?php

namespace Modules\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Core\App\Entities\Country;

class CountriesSeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['code' => 'RS', 'iso3' => 'SRB', 'name' => 'Srbija', 'phone_code' => '+381', 'is_active' => true, 'sort_order' => 1],
            ['code' => 'HR', 'iso3' => 'HRV', 'name' => 'Hrvatska', 'phone_code' => '+385', 'is_active' => true, 'sort_order' => 10],
            ['code' => 'BA', 'iso3' => 'BIH', 'name' => 'Bosna i Hercegovina', 'phone_code' => '+387', 'is_active' => true, 'sort_order' => 11],
            ['code' => 'ME', 'iso3' => 'MNE', 'name' => 'Crna Gora', 'phone_code' => '+382', 'is_active' => true, 'sort_order' => 12],
            ['code' => 'MK', 'iso3' => 'MKD', 'name' => 'Severna Makedonija', 'phone_code' => '+389', 'is_active' => true, 'sort_order' => 13],
            ['code' => 'SI', 'iso3' => 'SVN', 'name' => 'Slovenija', 'phone_code' => '+386', 'is_active' => true, 'sort_order' => 14],
            ['code' => 'RO', 'iso3' => 'ROU', 'name' => 'Rumunija', 'phone_code' => '+40', 'is_active' => true, 'sort_order' => 20],
            ['code' => 'BG', 'iso3' => 'BGR', 'name' => 'Bugarska', 'phone_code' => '+359', 'is_active' => true, 'sort_order' => 21],
            ['code' => 'HU', 'iso3' => 'HUN', 'name' => 'Mađarska', 'phone_code' => '+36', 'is_active' => true, 'sort_order' => 22],
            ['code' => 'AT', 'iso3' => 'AUT', 'name' => 'Austrija', 'phone_code' => '+43', 'is_active' => true, 'sort_order' => 30],
            ['code' => 'DE', 'iso3' => 'DEU', 'name' => 'Nemačka', 'phone_code' => '+49', 'is_active' => true, 'sort_order' => 31],
            ['code' => 'CH', 'iso3' => 'CHE', 'name' => 'Švajcarska', 'phone_code' => '+41', 'is_active' => true, 'sort_order' => 32],
            ['code' => 'IT', 'iso3' => 'ITA', 'name' => 'Italija', 'phone_code' => '+39', 'is_active' => true, 'sort_order' => 33],
            ['code' => 'GR', 'iso3' => 'GRC', 'name' => 'Grčka', 'phone_code' => '+30', 'is_active' => true, 'sort_order' => 34],
            ['code' => 'GB', 'iso3' => 'GBR', 'name' => 'Velika Britanija', 'phone_code' => '+44', 'is_active' => true, 'sort_order' => 40],
            ['code' => 'FR', 'iso3' => 'FRA', 'name' => 'Francuska', 'phone_code' => '+33', 'is_active' => true, 'sort_order' => 41],
            ['code' => 'US', 'iso3' => 'USA', 'name' => 'Sjedinjene Američke Države', 'phone_code' => '+1', 'is_active' => true, 'sort_order' => 50],
            ['code' => 'RU', 'iso3' => 'RUS', 'name' => 'Rusija', 'phone_code' => '+7', 'is_active' => true, 'sort_order' => 51],
            ['code' => 'CN', 'iso3' => 'CHN', 'name' => 'Kina', 'phone_code' => '+86', 'is_active' => true, 'sort_order' => 60],
            ['code' => 'AU', 'iso3' => 'AUS', 'name' => 'Australija', 'phone_code' => '+61', 'is_active' => true, 'sort_order' => 70],
        ];

        foreach ($countries as $data) {
            Country::updateOrCreate(
                ['code' => $data['code']],
                $data
            );
        }
    }
}
