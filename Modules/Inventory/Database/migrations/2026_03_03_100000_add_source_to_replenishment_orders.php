<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_replenishment_orders', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_replenishment_orders', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
