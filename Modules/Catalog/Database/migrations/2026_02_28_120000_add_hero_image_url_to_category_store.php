<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('category_store') || Schema::hasColumn('category_store', 'hero_image_url')) {
            return;
        }
        Schema::table('category_store', function (Blueprint $table) {
            $table->string('hero_image_url', 1000)->nullable()->after('hero_media_id');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('category_store') && Schema::hasColumn('category_store', 'hero_image_url')) {
            Schema::table('category_store', function (Blueprint $table) {
                $table->dropColumn('hero_image_url');
            });
        }
    }
};
