<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('sku')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('special_price', 12, 2)->nullable();
            $table->integer('vat_rate')->default(20);
            $table->string('stock_status')->default('in_stock');
            $table->boolean('enabled')->default(true);
            $table->decimal('weight', 10, 2)->nullable();
            $table->integer('position')->default(0);
            $table->unsignedBigInteger('legacy_product_id')->nullable()->index();
            $table->timestamps();

            $table->index(['product_id', 'sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
