<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Must run after create_stores_table (2026_02_12_000000) because of store_id foreign key.
     */
    public function up(): void
    {
        if (!Schema::hasTable('stores')) {
            return;
        }

        if (Schema::hasTable('store_theme_settings')) {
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
