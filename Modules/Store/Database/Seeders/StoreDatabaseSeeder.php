<?php

namespace Modules\Store\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Store\App\Models\Store;

class StoreDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(StorePermissionsSeeder::class);

        if (Store::count() > 0) {
            $defaultStore = Store::where('is_default', true)->first();
            if ($defaultStore && $defaultStore->storefront_theme === null) {
                $defaultStore->update(['storefront_theme' => 'storefront-galena-medic']);
            }

            return;
        }

        $domain = env('STORE_DEFAULT_DOMAIN')
            ?? parse_url(config('app.url'), PHP_URL_HOST)
            ?? 'localhost';

        Store::create([
            'name' => 'Default Store',
            'domain' => $domain,
            'code' => 'DEFAULT',
            'email' => config('mail.from.address', 'store@example.com'),
            'currency' => 'RSD',
            'currency_symbol' => 'din',
            'timezone' => 'Europe/Belgrade',
            'locale' => config('app.locale', 'sr'),
            'storefront_theme' => 'storefront-galena-medic',
            'is_active' => true,
            'is_default' => true,
        ]);
    }
}
