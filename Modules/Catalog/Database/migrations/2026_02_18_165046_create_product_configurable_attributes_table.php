<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_configurable_attributes')) {
            return;
        }
        
        Schema::create('product_configurable_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            // TODO: Add foreign key constraint when attributes table is created
            // $table->foreignId('attribute_id')->constrained('attributes')->cascadeOnDelete();
            $table->unsignedBigInteger('attribute_id');
            $table->integer('position')->default(0);
            $table->timestamps();
            
            $table->unique(['product_id', 'attribute_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_configurable_attributes');
    }
};
