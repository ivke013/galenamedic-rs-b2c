<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_menu_items', function (Blueprint $table) {
            $table->string('icon_class')->nullable()->after('open_in_new_tab');
            $table->boolean('dont_link')->default(false)->after('icon_class');
            $table->boolean('dont_show_link')->default(false)->after('dont_link');
            $table->boolean('dont_show_link_mobile')->default(false)->after('dont_show_link');
            $table->string('menu_type', 20)->default('narrow')->after('dont_show_link_mobile');
            $table->string('popup_position', 50)->nullable()->after('menu_type');
            $table->unsignedTinyInteger('popup_columns')->nullable()->after('popup_position');
            $table->string('popup_max_width', 50)->nullable()->after('popup_columns');
            $table->string('background_image')->nullable()->after('popup_max_width');
        });
    }

    public function down(): void
    {
        Schema::table('cms_menu_items', function (Blueprint $table) {
            $table->dropColumn([
                'icon_class', 'dont_link', 'dont_show_link', 'dont_show_link_mobile',
                'menu_type', 'popup_position', 'popup_columns', 'popup_max_width', 'background_image',
            ]);
        });
    }
};
