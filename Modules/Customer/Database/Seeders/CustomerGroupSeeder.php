<?php

namespace Modules\Customer\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Customer\App\Models\CustomerGroup;

class CustomerGroupSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            ['name' => 'General', 'code' => 'general'],
            ['name' => 'Wholesale', 'code' => 'wholesale'],
            ['name' => 'Retailer', 'code' => 'retailer'],
            ['name' => 'VIP', 'code' => 'vip'],
        ];

        foreach ($groups as $g) {
            CustomerGroup::firstOrCreate(['code' => $g['code']], ['name' => $g['name']]);
        }
    }
}
