<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stores') || !Schema::hasTable('categories')) {
            return;
        }

        Schema::table('stores', function (Blueprint $table) {
            $table->foreignId('root_category_id')->nullable()->after('is_default')
                ->constrained('categories')->nullOnDelete();
        });

        $defaultCategory = DB::table('categories')->where('is_default', true)->first();
        if ($defaultCategory) {
            DB::table('stores')->update(['root_category_id' => $defaultCategory->id]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('stores')) {
            return;
        }
        Schema::table('stores', function (Blueprint $table) {
            $table->dropForeign(['root_category_id']);
        });
    }
};
