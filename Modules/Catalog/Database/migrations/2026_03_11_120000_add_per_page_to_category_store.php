<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_store', function (Blueprint $table) {
            if (! Schema::hasColumn('category_store', 'per_page')) {
                $table->unsignedSmallInteger('per_page')->nullable()->after('product_columns');
            }
        });
    }

    public function down(): void
    {
        Schema::table('category_store', function (Blueprint $table) {
            if (Schema::hasColumn('category_store', 'per_page')) {
                $table->dropColumn('per_page');
            }
        });
    }
};
