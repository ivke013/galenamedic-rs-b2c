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
        if (!Schema::hasColumn('category_store', 'meta_robots')) {
            Schema::table('category_store', function (Blueprint $table) {
                $table->string('meta_robots', 100)->nullable()->after('meta_description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('category_store', 'meta_robots')) {
            Schema::table('category_store', fn (Blueprint $table) => $table->dropColumn('meta_robots'));
        }
    }
};
