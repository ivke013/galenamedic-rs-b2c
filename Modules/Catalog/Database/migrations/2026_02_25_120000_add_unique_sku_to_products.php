<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ensure SKU is unique: fix NULLs and duplicates, then add unique index.
     */
    public function up(): void
    {
        $table = 'products';

        // Set NULL or empty SKUs to unique placeholder (LEGACY-{id})
        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement("UPDATE {$table} SET sku = CONCAT('LEGACY-', id) WHERE sku IS NULL OR sku = ''");
        } else {
            foreach (DB::table($table)->whereNull('sku')->orWhere('sku', '')->get(['id']) as $row) {
                DB::table($table)->where('id', $row->id)->update(['sku' => 'LEGACY-' . $row->id]);
            }
        }

        // Fix duplicate SKUs: keep first occurrence, others get LEGACY-{id}
        $duplicates = DB::table($table)
            ->select('sku')
            ->groupBy('sku')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('sku');

        foreach ($duplicates as $sku) {
            $ids = DB::table($table)->where('sku', $sku)->orderBy('id')->pluck('id');
            $first = $ids->shift();
            foreach ($ids as $id) {
                DB::table($table)->where('id', $id)->update(['sku' => 'LEGACY-' . $id]);
            }
        }

        Schema::table($table, function (Blueprint $t) {
            $t->unique('sku');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropUnique(['sku']);
        });
    }
};
