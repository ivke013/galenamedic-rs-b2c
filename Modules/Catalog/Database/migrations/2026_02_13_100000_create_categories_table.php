<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name'); // Simple string for now, can be JSON for multi-locale
            $table->string('slug')->nullable();
            $table->boolean('enabled')->default(true);
            $table->boolean('include_in_menu')->default(true);
            $table->boolean('is_default')->default(false);
            $table->string('image_path')->nullable();
            $table->json('description_above')->nullable(); // HTML content per locale
            $table->json('description_below')->nullable(); // HTML content per locale
            $table->string('display_mode')->default('products_and_page'); // products, page, products_and_page
            $table->string('sort_by')->default('position'); // position, name, price, newest
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
