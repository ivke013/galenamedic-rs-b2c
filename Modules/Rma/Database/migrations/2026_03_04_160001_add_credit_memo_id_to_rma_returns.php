<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rma_returns')) {
            return;
        }
        Schema::table('rma_returns', function (Blueprint $table) {
            if (! Schema::hasColumn('rma_returns', 'credit_memo_id')) {
                $table->unsignedBigInteger('credit_memo_id')->nullable()->after('received_at');
                $table->foreign('credit_memo_id')->references('id')->on('credit_memos')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('rma_returns')) {
            return;
        }
        Schema::table('rma_returns', function (Blueprint $table) {
            if (Schema::hasColumn('rma_returns', 'credit_memo_id')) {
                $table->dropForeign(['credit_memo_id']);
            }
        });
    }
};
