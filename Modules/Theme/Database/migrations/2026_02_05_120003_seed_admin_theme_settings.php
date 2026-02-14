<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seeds admin_theme and admin_theme_settings into settings table (global admin appearance).
     */
    public function up(): void
    {
        $exists = DB::table('settings')
            ->where('group', 'admin_appearance')
            ->where('name', 'admin_theme')
            ->exists();

        if (!$exists) {
            $now = now();
            DB::table('settings')->insert([
                [
                    'group' => 'admin_appearance',
                    'name' => 'admin_theme',
                    'payload' => json_encode('admin-default'),
                    'locked' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'group' => 'admin_appearance',
                    'name' => 'admin_theme_settings',
                    'payload' => json_encode(new \stdClass()),
                    'locked' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('group', 'admin_appearance')->delete();
    }
};
