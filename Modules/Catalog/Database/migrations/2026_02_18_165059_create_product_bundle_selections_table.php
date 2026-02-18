<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_bundle_selections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_option_id')->constrained('product_bundle_options')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('qty')->default(1);
            $table->boolean('is_default')->default(false);
            $table->integer('position')->default(0);
            $table->timestamps();
            
            $table->unique(['bundle_option_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_bundle_selections');
    }
};
