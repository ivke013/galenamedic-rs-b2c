<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Uklanja storefront i admin_enabled polja iz localization grupe.
     * Ostavlja samo admin_default_language. Ostala polja pripadaju Store modulu.
     */
    public function up(): void
    {
        $toRemove = ['default_language', 'enabled_languages', 'fallback_language', 'auto_detect_locale', 'admin_enabled_languages'];
        DB::table('settings')
            ->where('group', 'localization')
            ->whereIn('name', $toRemove)
            ->delete();
    }

    public function down(): void
    {
        $locale = config('app.locale', 'en');
        $fallback = config('app.fallback_locale', 'en');
        $now = now();
        $rows = [
            ['group' => 'localization', 'name' => 'default_language', 'payload' => json_encode($locale), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'localization', 'name' => 'enabled_languages', 'payload' => json_encode([$locale]), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'localization', 'name' => 'fallback_language', 'payload' => json_encode($fallback), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'localization', 'name' => 'auto_detect_locale', 'payload' => json_encode(false), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'localization', 'name' => 'admin_enabled_languages', 'payload' => json_encode(['en', 'sr']), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
        ];
        foreach ($rows as $row) {
            DB::table('settings')->insert($row);
        }
    }
};
