<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('themes')->where('name', 'admin-simple')->exists()) {
            return;
        }
        $now = now();
        DB::table('themes')->insert([
            'name' => 'admin-simple',
            'title' => 'Admin Simple',
            'version' => '1.0.0',
            'author' => null,
            'description' => 'Simple Bootstrap 5 admin theme with dynamic sidebar menu',
            'path' => 'admin/admin-simple',
            'thumbnail' => 'screenshot.png',
            'type' => 'admin',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('themes')->where('name', 'admin-simple')->delete();
    }
};
