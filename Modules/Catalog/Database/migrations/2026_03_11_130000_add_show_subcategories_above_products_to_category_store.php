<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_store', function (Blueprint $table) {
            if (! Schema::hasColumn('category_store', 'show_subcategories_above_products')) {
                $table->boolean('show_subcategories_above_products')->default(true)->after('subcategory_columns');
            }
        });
    }

    public function down(): void
    {
        Schema::table('category_store', function (Blueprint $table) {
            if (Schema::hasColumn('category_store', 'show_subcategories_above_products')) {
                $table->dropColumn('show_subcategories_above_products');
            }
        });
    }
};
