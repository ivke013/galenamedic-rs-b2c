<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('category_store')) {
            return;
        }
        Schema::table('category_store', function (Blueprint $table) {
            if (!Schema::hasColumn('category_store', 'og_image_media_id')) {
                $table->unsignedBigInteger('og_image_media_id')->nullable()->after('og_image_override');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('category_store')) {
            return;
        }
        Schema::table('category_store', function (Blueprint $table) {
            if (Schema::hasColumn('category_store', 'og_image_media_id')) {
                $table->dropColumn('og_image_media_id');
            }
        });
    }
};
