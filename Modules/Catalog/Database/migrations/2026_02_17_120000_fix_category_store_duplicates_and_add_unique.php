<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * - Remove duplicate (category_id, store_id) rows (keep lowest id)
     * - Add unique constraint to prevent future duplicates
     */
    public function up(): void
    {
        if (!Schema::hasTable('category_store')) {
            return;
        }

        // Find and delete duplicate (category_id, store_id) - keep row with smallest id
        $duplicates = DB::table('category_store')
            ->select('category_id', 'store_id', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('category_id', 'store_id')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($duplicates as $dup) {
            DB::table('category_store')
                ->where('category_id', $dup->category_id)
                ->where('store_id', $dup->store_id)
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }

        // Add unique constraint to prevent future duplicate (category_id, store_id)
        try {
            Schema::table('category_store', function ($table) {
                $table->unique(['category_id', 'store_id']);
            });
        } catch (\Throwable $e) {
            // Index may already exist, ignore
            if (strpos($e->getMessage(), 'Duplicate') === false && strpos($e->getMessage(), 'already exists') === false) {
                throw $e;
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('category_store')) {
            return;
        }
        Schema::table('category_store', function ($table) {
            $table->dropUnique(['category_id', 'store_id']);
        });
    }
};
