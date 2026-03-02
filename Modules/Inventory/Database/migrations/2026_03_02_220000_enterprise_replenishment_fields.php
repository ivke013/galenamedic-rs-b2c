<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_replenishment_orders', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('warehouse_id')->constrained('suppliers')->nullOnDelete();
            $table->string('po_number', 100)->nullable()->after('supplier_id');
            $table->timestamp('ordered_at')->nullable()->after('notes');
            $table->foreignId('ordered_by')->nullable()->after('ordered_at')->constrained('users')->nullOnDelete();
            $table->date('expected_date')->nullable()->after('ordered_by');
        });

        Schema::table('inventory_replenishment_order_items', function (Blueprint $table) {
            $table->unsignedInteger('received_qty')->default(0)->after('qty');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_replenishment_orders', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropForeign(['ordered_by']);
            $table->dropColumn(['supplier_id', 'po_number', 'ordered_at', 'ordered_by', 'expected_date']);
        });

        Schema::table('inventory_replenishment_order_items', function (Blueprint $table) {
            $table->dropColumn('received_qty');
        });
    }
};
