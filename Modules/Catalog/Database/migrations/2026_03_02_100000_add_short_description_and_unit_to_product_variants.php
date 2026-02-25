<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            if (!Schema::hasColumn('product_variants', 'short_description')) {
                $table->text('short_description')->nullable()->after('position');
            }
            if (!Schema::hasColumn('product_variants', 'unit_of_measure_id')) {
                $table->foreignId('unit_of_measure_id')->nullable()->after('weight')
                    ->constrained('units_of_measure')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            if (Schema::hasColumn('product_variants', 'short_description')) {
                $table->dropColumn('short_description');
            }
            if (Schema::hasColumn('product_variants', 'unit_of_measure_id')) {
                $table->dropForeign(['unit_of_measure_id']);
                $table->dropColumn('unit_of_measure_id');
            }
        });
    }
};
