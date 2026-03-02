<?php

namespace Modules\Inventory\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Store\App\Models\Store;

class MainWarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $stores = Store::orderBy('id')->get();

        if ($stores->isEmpty()) {
            $this->command?->warn('MainWarehouseSeeder: No store found. Run StoreDatabaseSeeder first.');

            return;
        }

        foreach ($stores as $store) {
            $warehouse = Warehouse::firstOrCreate(
                [
                    'store_id' => $store->id,
                    'code' => 'MAIN',
                ],
                [
                    'name' => __('inventory::inventory.main_warehouse'),
                    'address' => null,
                    'is_active' => true,
                    'default_for_store' => true,
                ]
            );

            if (! $warehouse->default_for_store) {
                Warehouse::where('store_id', $store->id)->update(['default_for_store' => false]);
                $warehouse->update(['default_for_store' => true]);
            }

            if ($store->default_warehouse_id !== $warehouse->id) {
                $store->update(['default_warehouse_id' => $warehouse->id]);
            }
        }
    }
}
