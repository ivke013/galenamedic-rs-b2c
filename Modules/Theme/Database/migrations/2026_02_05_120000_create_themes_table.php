<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('themes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique()->comment('Slug: storefront-classic');
            $table->string('title');
            $table->string('version', 50)->default('1.0.0');
            $table->string('author')->nullable();
            $table->text('description')->nullable();
            $table->string('path')->comment('Path relative to themes root, e.g. storefront-clasic');
            $table->string('thumbnail')->nullable();
            $table->string('type', 20)->default('storefront')->comment('storefront|admin');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('themes');
    }
};
