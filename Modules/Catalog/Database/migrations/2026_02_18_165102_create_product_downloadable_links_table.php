<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_downloadable_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->json('title')->nullable()->comment('Translatable title');
            $table->string('file_path')->nullable()->comment('Path to file or URL');
            $table->integer('download_limit')->nullable()->comment('NULL = unlimited');
            $table->integer('download_count')->default(0);
            $table->boolean('is_shareable')->default(false);
            $table->integer('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_downloadable_links');
    }
};
