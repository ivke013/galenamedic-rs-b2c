<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_replenishment_order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('replenishment_order_id');
            $table->foreign('replenishment_order_id', 'inv_repl_items_order_fk')->references('id')->on('inventory_replenishment_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('sku', 100)->nullable();
            $table->unsignedInteger('qty');
            $table->unsignedInteger('reorder_point_at_creation')->default(0);
            $table->unsignedInteger('on_hand_at_creation')->default(0);
            $table->timestamps();

            $table->index(['replenishment_order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_replenishment_order_items');
    }
};
