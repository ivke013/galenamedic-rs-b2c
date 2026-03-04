<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('credit_memos')) {
            return;
        }

        Schema::table('credit_memos', function (Blueprint $table) {
            if (!Schema::hasColumn('credit_memos', 'return_to_stock')) {
                $table->boolean('return_to_stock')->default(true)->after('issued_at');
            }
            if (!Schema::hasColumn('credit_memos', 'warehouse_id')) {
                $table->foreignId('warehouse_id')->nullable()->after('return_to_stock')
                    ->constrained('warehouses')->nullOnDelete();
            }
            if (!Schema::hasColumn('credit_memos', 'discount_total')) {
                $table->unsignedBigInteger('discount_total')->default(0)->after('subtotal');
            }
            if (!Schema::hasColumn('credit_memos', 'shipping_refund')) {
                $table->unsignedBigInteger('shipping_refund')->default(0)->after('discount_total');
            }
            if (!Schema::hasColumn('credit_memos', 'currency')) {
                $table->string('currency', 10)->nullable()->after('total');
            }
            if (!Schema::hasColumn('credit_memos', 'voided_at')) {
                $table->timestamp('voided_at')->nullable()->after('issued_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('credit_memos')) {
            return;
        }

        Schema::table('credit_memos', function (Blueprint $table) {
            $cols = ['return_to_stock', 'warehouse_id', 'discount_total', 'shipping_refund', 'currency', 'voided_at'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('credit_memos', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
