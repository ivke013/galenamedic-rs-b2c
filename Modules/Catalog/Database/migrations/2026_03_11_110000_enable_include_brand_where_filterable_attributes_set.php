<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('category_store') || ! \Illuminate\Support\Facades\Schema::hasColumn('category_store', 'include_brand_in_filters')) {
            return;
        }
        // Enable brand in filters for categories that have filterable attributes set (legacy rows were default false).
        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::table('category_store')
                ->where('include_brand_in_filters', false)
                ->whereNotNull('filterable_attribute_ids')
                ->whereRaw("JSON_LENGTH(COALESCE(filterable_attribute_ids, '[]')) > 0")
                ->update(['include_brand_in_filters' => true]);
        } else {
            DB::table('category_store')
                ->where('include_brand_in_filters', false)
                ->whereNotNull('filterable_attribute_ids')
                ->where('filterable_attribute_ids', '!=', '[]')
                ->update(['include_brand_in_filters' => true]);
        }
    }

    public function down(): void
    {
        // Optional: revert would require storing previous values; leave no-op.
    }
};
