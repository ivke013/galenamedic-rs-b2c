<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Ubacuje podrazumevane LocalizationSettings ako grupa 'localization' ne postoji u settings tabeli.
     */
    public function up(): void
    {
        $exists = DB::table('settings')
            ->where('group', 'localization')
            ->exists();

        if ($exists) {
            return;
        }

        $locale = config('app.locale', 'en');
        $fallback = config('app.fallback_locale', 'en');
        $now = now();

        $defaults = [
            ['group' => 'localization', 'name' => 'default_language', 'payload' => json_encode($locale), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'localization', 'name' => 'enabled_languages', 'payload' => json_encode([$locale]), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'localization', 'name' => 'fallback_language', 'payload' => json_encode($fallback), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'localization', 'name' => 'auto_detect_locale', 'payload' => json_encode(false), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'localization', 'name' => 'admin_default_language', 'payload' => json_encode($locale), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'localization', 'name' => 'admin_enabled_languages', 'payload' => json_encode(['en', 'sr']), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
        ];

        DB::table('settings')->insert($defaults);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')->where('group', 'localization')->delete();
    }
};
