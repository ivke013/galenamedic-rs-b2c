<?php

namespace Modules\Settings\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds default values for all settings groups so Spatie Laravel Settings can load them.
 * Used in tests and when setting up a fresh app.
 */
class SettingsDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'store' => [
                'store_name' => 'Store',
                'store_email' => 'store@example.com',
                'store_address' => '',
                'store_phone' => '',
                'currency' => 'RSD',
                'currency_symbol' => 'RSD',
                'tax_rate' => 20,
            ],
            'theme' => [
                'active_theme' => 'storefront-clasic',
                'storefront_theme' => 'storefront-clasic',
                'admin_theme' => 'admin-default',
                'logo' => '',
                'favicon' => '',
                'primary_color' => '',
                'secondary_color' => '',
            ],
            'notifications' => [
                'email_notifications_enabled' => false,
                'email_from_address' => 'noreply@example.com',
                'email_from_name' => 'Store',
                'sms_notifications_enabled' => false,
                'sms_provider' => '',
                'sms_api_key' => '',
            ],
            'payments' => [
                'stripe_enabled' => false,
                'stripe_public_key' => '',
                'stripe_secret_key' => '',
                'paypal_enabled' => false,
                'paypal_client_id' => '',
                'paypal_secret' => '',
                'cash_on_delivery_enabled' => true,
            ],
            'seo' => [
                'default_meta_title' => 'Store',
                'default_meta_description' => '',
                'default_og_image' => '',
                'sitemap_enabled' => true,
                'google_analytics_id' => '',
                'google_tag_manager_id' => '',
            ],
            'shipping' => [
                'default_shipping_method' => 'flat_rate',
                'flat_rate_cost' => 0,
                'free_shipping_minimum' => 0,
                'courier_api_enabled' => false,
                'courier_api_endpoint' => '',
                'courier_api_key' => '',
            ],
        ];

        $now = now();
        foreach ($groups as $group => $defaults) {
            $exists = DB::table('settings')->where('group', $group)->exists();
            if ($exists) {
                continue;
            }
            foreach ($defaults as $name => $value) {
                DB::table('settings')->insert([
                    'group' => $group,
                    'name' => $name,
                    'payload' => json_encode($value),
                    'locked' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
