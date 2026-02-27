<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_redirects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('source_path');
            $table->string('target_url');
            $table->unsignedSmallInteger('redirect_type')->default(301);
            $table->string('status', 20)->default('active');
            $table->unsignedBigInteger('hits')->default(0);
            $table->timestamps();

            $table->unique(['store_id', 'source_path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_redirects');
    }
};
