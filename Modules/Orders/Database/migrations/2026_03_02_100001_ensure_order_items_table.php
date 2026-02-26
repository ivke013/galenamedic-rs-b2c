<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->unsignedBigInteger('product_id')->nullable();
                $table->unsignedBigInteger('product_variant_id')->nullable();
                $table->string('product_name')->nullable();
                $table->string('product_sku')->nullable();
                $table->unsignedInteger('quantity')->default(0);
                $table->unsignedInteger('qty_ordered')->default(0);
                $table->unsignedInteger('qty_invoiced')->default(0);
                $table->unsignedInteger('qty_shipped')->default(0);
                $table->unsignedInteger('qty_refunded')->default(0);
                $table->unsignedBigInteger('price')->default(0);
                $table->unsignedInteger('vat_rate')->default(0);
                $table->unsignedBigInteger('vat_amount')->default(0);
                $table->unsignedBigInteger('total')->default(0);
                $table->timestamps();

                $table->index('order_id');
            });
            return;
        }

        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'qty_ordered')) {
                $table->unsignedInteger('qty_ordered')->default(0)->after('quantity');
            }
            if (!Schema::hasColumn('order_items', 'qty_invoiced')) {
                $table->unsignedInteger('qty_invoiced')->default(0)->after('qty_ordered');
            }
            if (!Schema::hasColumn('order_items', 'qty_shipped')) {
                $table->unsignedInteger('qty_shipped')->default(0)->after('qty_invoiced');
            }
            if (!Schema::hasColumn('order_items', 'qty_refunded')) {
                $table->unsignedInteger('qty_refunded')->default(0)->after('qty_shipped');
            }
        });

        if (Schema::hasColumn('order_items', 'qty_ordered') && Schema::hasColumn('order_items', 'quantity')) {
            DB::table('order_items')->where('qty_ordered', 0)->update(['qty_ordered' => DB::raw('quantity')]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('order_items')) {
            return;
        }
        Schema::table('order_items', function (Blueprint $table) {
            $cols = ['qty_ordered', 'qty_invoiced', 'qty_shipped', 'qty_refunded'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('order_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
