<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // \App\Models\User::factory(10)->create();

        // \App\Models\User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        $this->call([
            \Modules\Customer\Database\Seeders\CustomerDatabaseSeeder::class,
            LocalizationSettingsSeeder::class,
            \Modules\Settings\Database\Seeders\SettingsDefaultsSeeder::class,
            PageAssignmentSeeder::class,
            RolesAndPermissionsSeeder::class,
            \Modules\Core\Database\Seeders\CoreDatabaseSeeder::class,
            \Modules\Store\Database\Seeders\StoreDatabaseSeeder::class,
            \Modules\Inventory\Database\Seeders\MainWarehouseSeeder::class,
            \Modules\Media\Database\Seeders\MediaDatabaseSeeder::class,
            \Modules\Catalog\Database\Seeders\BrandSeeder::class,
            \Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class,
            \Modules\Catalog\Database\Seeders\ProductDemoSeeder::class,
            DefaultUsersSeeder::class,
            \Modules\Cms\Database\Seeders\MenuSeeder::class,
            \Modules\Cms\Database\Seeders\BlogPostSeeder::class,
        ]);
    }
}
