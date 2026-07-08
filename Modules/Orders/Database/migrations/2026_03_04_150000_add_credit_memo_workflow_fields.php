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
            if (! Schema::hasColumn('credit_memos', 'adjustment_refund')) {
                $table->unsignedBigInteger('adjustment_refund')->default(0)->after('shipping_refund');
            }
            if (! Schema::hasColumn('credit_memos', 'adjustment_fee')) {
                $table->unsignedBigInteger('adjustment_fee')->default(0)->after('adjustment_refund');
            }
            if (! Schema::hasColumn('credit_memos', 'comment')) {
                $table->text('comment')->nullable()->after('adjustment_fee');
            }
            if (! Schema::hasColumn('credit_memos', 'refund_method')) {
                $table->string('refund_method', 50)->nullable()->after('comment');
            }
            if (! Schema::hasColumn('credit_memos', 'send_email')) {
                $table->boolean('send_email')->default(false)->after('refund_method');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('credit_memos')) {
            return;
        }

        Schema::table('credit_memos', function (Blueprint $table) {
            $cols = ['adjustment_refund', 'adjustment_fee', 'comment', 'refund_method', 'send_email'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('credit_memos', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
