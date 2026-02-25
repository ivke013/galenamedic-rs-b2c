<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_bundle_selections', function (Blueprint $table) {
            $table->decimal('price_delta', 12, 4)->nullable()->default(0)->after('qty')->comment('Surcharge in fixed pricing mode');
        });
    }

    public function down(): void
    {
        Schema::table('product_bundle_selections', function (Blueprint $table) {
            $table->dropColumn('price_delta');
        });
    }
};
