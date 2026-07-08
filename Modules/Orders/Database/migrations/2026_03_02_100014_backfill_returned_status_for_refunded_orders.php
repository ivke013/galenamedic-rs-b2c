<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Backfill order status to 'returned' for orders that have payment_status = 'refunded'.
     * This ensures existing refunded orders are consistent with the new returned status.
     */
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        DB::table('orders')
            ->where('payment_status', 'refunded')
            ->where('status', '!=', 'returned')
            ->update(['status' => 'returned']);
    }

    /**
     * Reverse: set status back to 'delivered' for orders that were backfilled.
     * Note: This may not perfectly restore original status (shipped vs delivered).
     */
    public function down(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        DB::table('orders')
            ->where('payment_status', 'refunded')
            ->where('status', 'returned')
            ->update(['status' => 'delivered']);
    }
};
