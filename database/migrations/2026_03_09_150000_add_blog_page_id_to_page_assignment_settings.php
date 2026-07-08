<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add blog_page_id to page_assignment settings (for existing installations).
     */
    public function up(): void
    {
        $exists = DB::table('settings')
            ->where('group', 'page_assignment')
            ->where('name', 'blog_page_id')
            ->exists();

        if (! $exists) {
            DB::table('settings')->insert([
                'group' => 'page_assignment',
                'name' => 'blog_page_id',
                'payload' => json_encode(null),
                'locked' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('group', 'page_assignment')
            ->where('name', 'blog_page_id')
            ->delete();
    }
};
