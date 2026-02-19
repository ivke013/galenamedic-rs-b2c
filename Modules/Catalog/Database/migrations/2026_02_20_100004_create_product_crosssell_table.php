<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_crosssell', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('crosssell_product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('position')->default(0);
            $table->timestamps();
            
            $table->unique(['product_id', 'crosssell_product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_crosssell');
    }
};
