<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_menu_items', function (Blueprint $table) {
            $table->string('css_class')->nullable()->after('background_image');
            $table->string('html_id', 100)->nullable()->after('css_class');
            $table->string('title_attr', 255)->nullable()->after('html_id');
            $table->text('description')->nullable()->after('title_attr');
            $table->string('tip_label', 255)->nullable()->after('description');
            $table->string('tip_text_color', 50)->nullable()->after('tip_label');
            $table->string('tip_bg_color', 50)->nullable()->after('tip_text_color');
        });
    }

    public function down(): void
    {
        Schema::table('cms_menu_items', function (Blueprint $table) {
            $table->dropColumn(['css_class', 'html_id', 'title_attr', 'description', 'tip_label', 'tip_text_color', 'tip_bg_color']);
        });
    }
};
