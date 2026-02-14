<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Uklanja grup 'theme' iz settings tabele (Theme podešavanja uklonjena iz Settings modula).
     */
    public function up(): void
    {
        DB::table('settings')->where('group', 'theme')->delete();
    }

    public function down(): void
    {
        $now = now();
        $defaults = [
            ['group' => 'theme', 'name' => 'active_theme', 'payload' => json_encode('storefront-clasic'), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'theme', 'name' => 'storefront_theme', 'payload' => json_encode('storefront-clasic'), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'theme', 'name' => 'admin_theme', 'payload' => json_encode('admin-default'), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'theme', 'name' => 'logo', 'payload' => json_encode(''), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'theme', 'name' => 'favicon', 'payload' => json_encode(''), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'theme', 'name' => 'primary_color', 'payload' => json_encode(''), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
            ['group' => 'theme', 'name' => 'secondary_color', 'payload' => json_encode(''), 'locked' => false, 'created_at' => $now, 'updated_at' => $now],
        ];
        foreach ($defaults as $row) {
            DB::table('settings')->insert($row);
        }
    }
};
