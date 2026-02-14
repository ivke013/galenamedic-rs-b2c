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
        $now = now();

        $defaults = [
            ['group' => 'localization', 'name' => 'admin_default_language', 'payload' => json_encode($locale), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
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
