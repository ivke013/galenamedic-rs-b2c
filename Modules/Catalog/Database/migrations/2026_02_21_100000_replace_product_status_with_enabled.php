<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sync enabled from status before dropping (active -> true, inactive/draft -> false)
        if (Schema::hasColumn('products', 'status') && Schema::hasColumn('products', 'enabled')) {
            DB::table('products')
                ->where('status', 'active')
                ->update(['enabled' => true]);
            DB::table('products')
                ->whereIn('status', ['inactive', 'draft'])
                ->update(['enabled' => false]);
        }

        if (Schema::hasColumn('products', 'status')) {
            Schema::table('products', function ($table) {
                $table->dropColumn('status');
            });
        }
    }

    public function down(): void
    {
        Schema::table('products', function ($table) {
            $table->string('status')->default('active')->after('price');
        });

        DB::table('products')
            ->where('enabled', true)
            ->update(['status' => 'active']);
        DB::table('products')
            ->where('enabled', false)
            ->update(['status' => 'inactive']);
    }
};
