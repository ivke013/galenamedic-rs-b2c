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
            ['code' => 'PL', 'iso3' => 'POL', 'name' => 'Poljska', 'phone_code' => '+48', 'is_active' => true, 'sort_order' => 23],
            ['code' => 'CZ', 'iso3' => 'CZE', 'name' => 'Češka', 'phone_code' => '+420', 'is_active' => true, 'sort_order' => 24],
            ['code' => 'SK', 'iso3' => 'SVK', 'name' => 'Slovačka', 'phone_code' => '+421', 'is_active' => true, 'sort_order' => 25],
            ['code' => 'UA', 'iso3' => 'UKR', 'name' => 'Ukrajina', 'phone_code' => '+380', 'is_active' => true, 'sort_order' => 26],
            ['code' => 'AT', 'iso3' => 'AUT', 'name' => 'Austrija', 'phone_code' => '+43', 'is_active' => true, 'sort_order' => 30],
            ['code' => 'DE', 'iso3' => 'DEU', 'name' => 'Nemačka', 'phone_code' => '+49', 'is_active' => true, 'sort_order' => 31],
            ['code' => 'CH', 'iso3' => 'CHE', 'name' => 'Švajcarska', 'phone_code' => '+41', 'is_active' => true, 'sort_order' => 32],
            ['code' => 'IT', 'iso3' => 'ITA', 'name' => 'Italija', 'phone_code' => '+39', 'is_active' => true, 'sort_order' => 33],
            ['code' => 'GR', 'iso3' => 'GRC', 'name' => 'Grčka', 'phone_code' => '+30', 'is_active' => true, 'sort_order' => 34],
            ['code' => 'NL', 'iso3' => 'NLD', 'name' => 'Holandija', 'phone_code' => '+31', 'is_active' => true, 'sort_order' => 35],
            ['code' => 'BE', 'iso3' => 'BEL', 'name' => 'Belgija', 'phone_code' => '+32', 'is_active' => true, 'sort_order' => 36],
            ['code' => 'ES', 'iso3' => 'ESP', 'name' => 'Španija', 'phone_code' => '+34', 'is_active' => true, 'sort_order' => 37],
            ['code' => 'PT', 'iso3' => 'PRT', 'name' => 'Portugal', 'phone_code' => '+351', 'is_active' => true, 'sort_order' => 38],
            ['code' => 'SE', 'iso3' => 'SWE', 'name' => 'Švedska', 'phone_code' => '+46', 'is_active' => true, 'sort_order' => 39],
            ['code' => 'NO', 'iso3' => 'NOR', 'name' => 'Norveška', 'phone_code' => '+47', 'is_active' => true, 'sort_order' => 40],
            ['code' => 'DK', 'iso3' => 'DNK', 'name' => 'Danska', 'phone_code' => '+45', 'is_active' => true, 'sort_order' => 41],
            ['code' => 'FI', 'iso3' => 'FIN', 'name' => 'Finska', 'phone_code' => '+358', 'is_active' => true, 'sort_order' => 42],
            ['code' => 'IE', 'iso3' => 'IRL', 'name' => 'Irska', 'phone_code' => '+353', 'is_active' => true, 'sort_order' => 43],
            ['code' => 'GB', 'iso3' => 'GBR', 'name' => 'Velika Britanija', 'phone_code' => '+44', 'is_active' => true, 'sort_order' => 44],
            ['code' => 'FR', 'iso3' => 'FRA', 'name' => 'Francuska', 'phone_code' => '+33', 'is_active' => true, 'sort_order' => 45],
            ['code' => 'TR', 'iso3' => 'TUR', 'name' => 'Turska', 'phone_code' => '+90', 'is_active' => true, 'sort_order' => 46],
            ['code' => 'IL', 'iso3' => 'ISR', 'name' => 'Izrael', 'phone_code' => '+972', 'is_active' => true, 'sort_order' => 47],
            ['code' => 'AE', 'iso3' => 'ARE', 'name' => 'Ujedinjeni Arapski Emirati', 'phone_code' => '+971', 'is_active' => true, 'sort_order' => 48],
            ['code' => 'SA', 'iso3' => 'SAU', 'name' => 'Saudijska Arabija', 'phone_code' => '+966', 'is_active' => true, 'sort_order' => 49],
            ['code' => 'EG', 'iso3' => 'EGY', 'name' => 'Egipat', 'phone_code' => '+20', 'is_active' => true, 'sort_order' => 50],
            ['code' => 'US', 'iso3' => 'USA', 'name' => 'Sjedinjene Američke Države', 'phone_code' => '+1', 'is_active' => true, 'sort_order' => 60],
            ['code' => 'CA', 'iso3' => 'CAN', 'name' => 'Kanada', 'phone_code' => '+1', 'is_active' => true, 'sort_order' => 61],
            ['code' => 'MX', 'iso3' => 'MEX', 'name' => 'Meksiko', 'phone_code' => '+52', 'is_active' => true, 'sort_order' => 62],
            ['code' => 'BR', 'iso3' => 'BRA', 'name' => 'Brazil', 'phone_code' => '+55', 'is_active' => true, 'sort_order' => 63],
            ['code' => 'AR', 'iso3' => 'ARG', 'name' => 'Argentina', 'phone_code' => '+54', 'is_active' => true, 'sort_order' => 64],
            ['code' => 'CL', 'iso3' => 'CHL', 'name' => 'Čile', 'phone_code' => '+56', 'is_active' => true, 'sort_order' => 65],
            ['code' => 'CO', 'iso3' => 'COL', 'name' => 'Kolumbija', 'phone_code' => '+57', 'is_active' => true, 'sort_order' => 66],
            ['code' => 'RU', 'iso3' => 'RUS', 'name' => 'Rusija', 'phone_code' => '+7', 'is_active' => true, 'sort_order' => 70],
            ['code' => 'CN', 'iso3' => 'CHN', 'name' => 'Kina', 'phone_code' => '+86', 'is_active' => true, 'sort_order' => 80],
            ['code' => 'JP', 'iso3' => 'JPN', 'name' => 'Japan', 'phone_code' => '+81', 'is_active' => true, 'sort_order' => 81],
            ['code' => 'KR', 'iso3' => 'KOR', 'name' => 'Južna Koreja', 'phone_code' => '+82', 'is_active' => true, 'sort_order' => 82],
            ['code' => 'IN', 'iso3' => 'IND', 'name' => 'Indija', 'phone_code' => '+91', 'is_active' => true, 'sort_order' => 83],
            ['code' => 'ID', 'iso3' => 'IDN', 'name' => 'Indonezija', 'phone_code' => '+62', 'is_active' => true, 'sort_order' => 84],
            ['code' => 'TH', 'iso3' => 'THA', 'name' => 'Tajland', 'phone_code' => '+66', 'is_active' => true, 'sort_order' => 85],
            ['code' => 'VN', 'iso3' => 'VNM', 'name' => 'Vijetnam', 'phone_code' => '+84', 'is_active' => true, 'sort_order' => 86],
            ['code' => 'PH', 'iso3' => 'PHL', 'name' => 'Filipini', 'phone_code' => '+63', 'is_active' => true, 'sort_order' => 87],
            ['code' => 'MY', 'iso3' => 'MYS', 'name' => 'Malezija', 'phone_code' => '+60', 'is_active' => true, 'sort_order' => 88],
            ['code' => 'SG', 'iso3' => 'SGP', 'name' => 'Singapur', 'phone_code' => '+65', 'is_active' => true, 'sort_order' => 89],
            ['code' => 'HK', 'iso3' => 'HKG', 'name' => 'Hong Kong', 'phone_code' => '+852', 'is_active' => true, 'sort_order' => 90],
            ['code' => 'AU', 'iso3' => 'AUS', 'name' => 'Australija', 'phone_code' => '+61', 'is_active' => true, 'sort_order' => 100],
            ['code' => 'NZ', 'iso3' => 'NZL', 'name' => 'Novi Zeland', 'phone_code' => '+64', 'is_active' => true, 'sort_order' => 101],
            ['code' => 'ZA', 'iso3' => 'ZAF', 'name' => 'Južna Afrika', 'phone_code' => '+27', 'is_active' => true, 'sort_order' => 110],
            ['code' => 'NG', 'iso3' => 'NGA', 'name' => 'Nigerija', 'phone_code' => '+234', 'is_active' => true, 'sort_order' => 111],
        ];

        foreach ($countries as $data) {
            Country::updateOrCreate(
                ['code' => $data['code']],
                $data
            );
        }
    }
}
