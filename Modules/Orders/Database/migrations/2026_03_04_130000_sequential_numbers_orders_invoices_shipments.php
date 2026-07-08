<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Update existing records to sequential numbers:
     * Orders: OR-00001, OR-00002, ...
     * Invoices: INV-00001, INV-00002, ...
     * Shipments: SHP-00001, SHP-00002, ...
     */
    public function up(): void
    {
        // Orders
        $orders = DB::table('orders')->orderBy('id')->get(['id', 'order_number']);
        $seq = 1;
        foreach ($orders as $row) {
            $newNumber = 'OR-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            DB::table('orders')->where('id', $row->id)->update(['order_number' => $newNumber]);
            $seq++;
        }

        // Invoices
        $invoices = DB::table('invoices')->orderBy('id')->get(['id', 'number']);
        $seq = 1;
        foreach ($invoices as $row) {
            $newNumber = 'INV-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            DB::table('invoices')->where('id', $row->id)->update(['number' => $newNumber]);
            $seq++;
        }

        // Shipments
        $shipments = DB::table('shipments')->orderBy('id')->get(['id', 'number']);
        $seq = 1;
        foreach ($shipments as $row) {
            $newNumber = 'SHP-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            DB::table('shipments')->where('id', $row->id)->update(['number' => $newNumber]);
            $seq++;
        }
    }

    public function down(): void
    {
        // Cannot restore original numbers
    }
};
