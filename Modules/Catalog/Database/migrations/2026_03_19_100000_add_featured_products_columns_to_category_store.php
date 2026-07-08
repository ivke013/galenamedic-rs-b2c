<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_store', function (Blueprint $table) {
            if (! Schema::hasColumn('category_store', 'featured_products_columns')) {
                $table->unsignedTinyInteger('featured_products_columns')->nullable()->after('featured_product_ids');
            }
        });
    }

    public function down(): void
    {
        Schema::table('category_store', function (Blueprint $table) {
            if (Schema::hasColumn('category_store', 'featured_products_columns')) {
                $table->dropColumn('featured_products_columns');
            }
        });
    }
};
