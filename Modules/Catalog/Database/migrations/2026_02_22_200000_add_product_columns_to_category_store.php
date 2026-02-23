<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('category_store')) {
            return;
        }
        if (!Schema::hasColumn('category_store', 'product_columns')) {
            Schema::table('category_store', function (Blueprint $table) {
                $after = Schema::hasColumn('category_store', 'subcategory_columns')
                    ? 'subcategory_columns'
                    : 'sort_by';
                $table->unsignedTinyInteger('product_columns')->nullable()->after($after);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('category_store', 'product_columns')) {
            Schema::table('category_store', function (Blueprint $table) {
                $table->dropColumn('product_columns');
            });
        }
    }
};
