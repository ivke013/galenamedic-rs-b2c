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
            if (!Schema::hasColumn('category_store', 'og_image_override')) {
                $table->string('og_image_override', 500)->nullable()->after('meta_robots');
            }
            if (!Schema::hasColumn('category_store', 'canonical_override')) {
                $table->string('canonical_override', 500)->nullable()->after('og_image_override');
            }
            if (!Schema::hasColumn('category_store', 'seo_data')) {
                $table->json('seo_data')->nullable()->after('canonical_override');
            }
            if (!Schema::hasColumn('category_store', 'include_in_sitemap')) {
                $table->boolean('include_in_sitemap')->default(true)->after('seo_data');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('category_store')) {
            return;
        }
        Schema::table('category_store', function (Blueprint $table) {
            $cols = ['og_image_override', 'canonical_override', 'seo_data', 'include_in_sitemap'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('category_store', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
