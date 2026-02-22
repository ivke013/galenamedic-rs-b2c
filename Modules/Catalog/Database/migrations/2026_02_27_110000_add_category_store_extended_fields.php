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
            $after = Schema::hasColumn('category_store', 'faq_items') ? 'faq_items' : 'include_in_sitemap';
            $last = $after;
            if (!Schema::hasColumn('category_store', 'hero_media_id')) {
                $table->unsignedBigInteger('hero_media_id')->nullable()->after($last);
                $last = 'hero_media_id';
            }
            if (!Schema::hasColumn('category_store', 'hero_link_url')) {
                $table->string('hero_link_url', 500)->nullable()->after($last);
                $last = 'hero_link_url';
            }
            if (!Schema::hasColumn('category_store', 'layout')) {
                $table->string('layout', 50)->default('default')->after($last);
                $last = 'layout';
            }
            if (!Schema::hasColumn('category_store', 'subcategory_display')) {
                $table->string('subcategory_display', 50)->default('grid')->after($last);
                $last = 'subcategory_display';
            }
            if (!Schema::hasColumn('category_store', 'subcategory_columns')) {
                $table->unsignedTinyInteger('subcategory_columns')->default(3)->after($last);
                $last = 'subcategory_columns';
            }
            if (!Schema::hasColumn('category_store', 'filterable_attribute_ids')) {
                $table->json('filterable_attribute_ids')->nullable()->after($last);
                $last = 'filterable_attribute_ids';
            }
            if (!Schema::hasColumn('category_store', 'is_anchor')) {
                $table->boolean('is_anchor')->default(true)->after($last);
                $last = 'is_anchor';
            }
            if (!Schema::hasColumn('category_store', 'visible_from')) {
                $table->timestamp('visible_from')->nullable()->after($last);
                $last = 'visible_from';
            }
            if (!Schema::hasColumn('category_store', 'visible_until')) {
                $table->timestamp('visible_until')->nullable()->after($last);
                $last = 'visible_until';
            }
            if (!Schema::hasColumn('category_store', 'gallery_media_ids')) {
                $table->json('gallery_media_ids')->nullable()->after($last);
                $last = 'gallery_media_ids';
            }
            if (!Schema::hasColumn('category_store', 'featured_product_ids')) {
                $table->json('featured_product_ids')->nullable()->after($last);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('category_store')) {
            return;
        }
        $cols = [
            'hero_media_id', 'hero_link_url', 'layout', 'subcategory_display', 'subcategory_columns',
            'filterable_attribute_ids', 'is_anchor', 'visible_from', 'visible_until',
            'gallery_media_ids', 'featured_product_ids',
        ];
        Schema::table('category_store', function (Blueprint $table) use ($cols) {
            foreach ($cols as $col) {
                if (Schema::hasColumn('category_store', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
