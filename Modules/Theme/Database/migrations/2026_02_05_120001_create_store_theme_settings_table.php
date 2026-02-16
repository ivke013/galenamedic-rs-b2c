<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stores')) {
            return;
        }

        Schema::create('store_theme_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('theme')->comment('Theme slug');
            $table->json('settings')->nullable()->comment('logo, favicon, colors, fonts, header/footer');
            $table->timestamps();

            $table->unique(['store_id', 'theme']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_theme_settings');
    }
};
