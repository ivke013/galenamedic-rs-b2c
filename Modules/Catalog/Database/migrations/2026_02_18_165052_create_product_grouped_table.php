<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_grouped', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('position')->default(0);
            $table->integer('qty')->default(1)->comment('Default quantity');
            $table->timestamps();
            
            $table->unique(['parent_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_grouped');
    }
};
