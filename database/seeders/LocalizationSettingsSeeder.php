<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LocalizationSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if settings already exist
        $existing = DB::table('settings')
            ->where('group', 'localization')
            ->exists();
            
        if ($existing) {
            $this->command->info('Localization settings already exist. Skipping...');
            return;
        }
        
        // Storefront localization defaults
        $defaults = [
            'default_language' => config('app.locale', 'en'),
            'enabled_languages' => [config('app.locale', 'en')],
            'fallback_language' => config('app.fallback_locale', 'en'),
            'auto_detect_locale' => false,
            'admin_default_language' => config('app.locale', 'en'),
            'admin_enabled_languages' => ['en', 'sr'],
        ];
        
        foreach ($defaults as $name => $value) {
            DB::table('settings')->insert([
                'group' => 'localization',
                'name' => $name,
                'payload' => json_encode($value),
                'locked' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        
        $this->command->info('Localization settings initialized successfully.');
    }
}
