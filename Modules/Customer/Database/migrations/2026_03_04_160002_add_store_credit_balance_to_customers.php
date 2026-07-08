<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'store_credit_balance')) {
                $table->unsignedBigInteger('store_credit_balance')->default(0)->after('notes');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'store_credit_balance')) {
                $table->dropColumn('store_credit_balance');
            }
        });
    }
};
