<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Set default sort to "newest" (newest products first) for all category-store associations
        DB::table('category_store')->update(['sort_by' => 'newest']);
    }

    public function down(): void
    {
        DB::table('category_store')->update(['sort_by' => 'position']);
    }
};
