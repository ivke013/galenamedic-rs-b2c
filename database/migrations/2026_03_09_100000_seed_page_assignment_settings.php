<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seed default page_assignment settings (null = use default behavior).
     */
    public function up(): void
    {
        $exists = DB::table('settings')->where('group', 'page_assignment')->exists();
        if ($exists) {
            return;
        }

        $now = now();
        $defaults = [
            'homepage_page_id' => null,
            'contact_page_id' => null,
            'about_page_id' => null,
        ];
        foreach ($defaults as $name => $value) {
            DB::table('settings')->insert([
                'group' => 'page_assignment',
                'name' => $name,
                'payload' => json_encode($value),
                'locked' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('group', 'page_assignment')->delete();
    }
};
