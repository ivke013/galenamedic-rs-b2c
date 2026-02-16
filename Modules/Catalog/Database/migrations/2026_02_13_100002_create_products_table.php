<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->json('name')->nullable(); // Translatable
            $table->json('slug')->nullable();
            $table->json('description')->nullable();
            $table->string('sku')->nullable();
            $table->unsignedBigInteger('price')->default(0); // In smallest unit
            $table->unsignedTinyInteger('vat_rate')->default(20);
            $table->string('status')->default('active');
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
