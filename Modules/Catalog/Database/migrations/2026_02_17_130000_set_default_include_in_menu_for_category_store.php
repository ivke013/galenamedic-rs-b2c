<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Set include_in_menu=true for all category_store rows (fixes existing data
     * that was attached with the old default of false).
     */
    public function up(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('category_store')) {
            return;
        }
        DB::table('category_store')
            ->where('include_in_menu', false)
            ->update(['include_in_menu' => true]);
    }

    public function down(): void
    {
        // Cannot safely revert - leave as-is
    }
};
