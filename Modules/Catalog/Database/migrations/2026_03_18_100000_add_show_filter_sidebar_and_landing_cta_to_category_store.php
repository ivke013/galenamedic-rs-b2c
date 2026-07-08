<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_store', function (Blueprint $table) {
            if (! Schema::hasColumn('category_store', 'show_filter_sidebar')) {
                $table->boolean('show_filter_sidebar')->default(true)->after('filter_show_counts');
            }
            if (! Schema::hasColumn('category_store', 'landing_cta_url')) {
                $table->string('landing_cta_url', 500)->nullable()->after('featured_product_ids');
            }
            if (! Schema::hasColumn('category_store', 'landing_cta_label')) {
                $table->string('landing_cta_label', 255)->nullable()->after('landing_cta_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('category_store', function (Blueprint $table) {
            if (Schema::hasColumn('category_store', 'show_filter_sidebar')) {
                $table->dropColumn('show_filter_sidebar');
            }
            if (Schema::hasColumn('category_store', 'landing_cta_label')) {
                $table->dropColumn('landing_cta_label');
            }
            if (Schema::hasColumn('category_store', 'landing_cta_url')) {
                $table->dropColumn('landing_cta_url');
            }
        });
    }
};
