<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
                $table->string('order_number')->unique();
                $table->json('customer')->nullable();
                $table->json('billing_address')->nullable();
                $table->json('shipping_address')->nullable();
                $table->unsignedBigInteger('subtotal')->default(0);
                $table->unsignedBigInteger('total_vat')->default(0);
                $table->unsignedBigInteger('total')->default(0);
                $table->unsignedBigInteger('shipping_cost')->default(0);
                $table->string('currency', 3)->default('RSD');
                $table->string('status', 50)->default('pending');
                $table->string('payment_status', 50)->default('pending');
                $table->string('shipment_status', 50)->nullable();
                $table->timestamp('placed_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->string('payment_method')->nullable();
                $table->string('shipping_method')->nullable();
                $table->timestamps();

                $table->index(['store_id', 'status']);
                $table->index(['placed_at', 'status']);
            });
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'store_id')) {
                $table->foreignId('store_id')->nullable()->after('id')->constrained('stores')->nullOnDelete();
            }
            if (!Schema::hasColumn('orders', 'currency')) {
                $table->string('currency', 3)->default('RSD')->after('shipping_cost');
            }
            if (!Schema::hasColumn('orders', 'shipment_status')) {
                $table->string('shipment_status', 50)->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('orders', 'placed_at')) {
                $table->timestamp('placed_at')->nullable()->after('shipment_status');
            }
            if (!Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('placed_at');
            }
            if (!Schema::hasColumn('orders', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('paid_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }
        Schema::table('orders', function (Blueprint $table) {
            $columns = ['store_id', 'currency', 'shipment_status', 'placed_at', 'paid_at', 'delivered_at'];
            foreach ($columns as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    if ($col === 'store_id') {
                        $table->dropForeign(['store_id']);
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });
    }
};
