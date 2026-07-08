<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('category_store')) {
            return;
        }
        Schema::table('category_store', function (Blueprint $table) {
            if (! Schema::hasColumn('category_store', 'include_brand_in_filters')) {
                $table->boolean('include_brand_in_filters')->default(false)->after('filterable_attribute_ids');
            }
            if (! Schema::hasColumn('category_store', 'filter_show_counts')) {
                $table->boolean('filter_show_counts')->default(true)->after('include_brand_in_filters');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('category_store')) {
            return;
        }
        Schema::table('category_store', function (Blueprint $table) {
            if (Schema::hasColumn('category_store', 'include_brand_in_filters')) {
                $table->dropColumn('include_brand_in_filters');
            }
            if (Schema::hasColumn('category_store', 'filter_show_counts')) {
                $table->dropColumn('filter_show_counts');
            }
        });
    }
};
