<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('credit_memos')) {
            return;
        }
        Schema::table('credit_memos', function (Blueprint $table) {
            if (! Schema::hasColumn('credit_memos', 'rma_return_id')) {
                $table->foreignId('rma_return_id')->nullable()->after('invoice_id')->constrained('rma_returns')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('credit_memos')) {
            return;
        }
        Schema::table('credit_memos', function (Blueprint $table) {
            if (Schema::hasColumn('credit_memos', 'rma_return_id')) {
                $table->dropForeign(['rma_return_id']);
            }
        });
    }
};
