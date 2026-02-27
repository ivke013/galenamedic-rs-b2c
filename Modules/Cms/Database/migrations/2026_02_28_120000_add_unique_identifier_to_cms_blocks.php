<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_blocks', function (Blueprint $table) {
            $table->index('store_id');
        });
        Schema::table('cms_blocks', function (Blueprint $table) {
            $table->dropUnique(['store_id', 'identifier']);
        });

        Schema::table('cms_blocks', function (Blueprint $table) {
            $table->unique('identifier');
        });
    }

    public function down(): void
    {
        Schema::table('cms_blocks', function (Blueprint $table) {
            $table->dropUnique(['identifier']);
        });

        Schema::table('cms_blocks', function (Blueprint $table) {
            $table->unique(['store_id', 'identifier']);
        });
        Schema::table('cms_blocks', function (Blueprint $table) {
            $table->dropIndex(['store_id']);
        });
    }
};
