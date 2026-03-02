<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('sku', 100)->nullable();
            $table->unsignedInteger('on_hand')->default(0);
            $table->unsignedInteger('reserved')->default(0);
            $table->unsignedInteger('incoming')->default(0);
            $table->unsignedInteger('min_qty')->default(0);
            $table->unsignedInteger('reorder_point')->default(0);
            $table->boolean('allow_backorder')->default(false);
            $table->timestamps();

            $table->unique(['warehouse_id', 'product_id', 'product_variant_id'], 'inventory_stocks_warehouse_product_variant_unique');
            $table->index(['warehouse_id', 'sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_stocks');
    }
};
