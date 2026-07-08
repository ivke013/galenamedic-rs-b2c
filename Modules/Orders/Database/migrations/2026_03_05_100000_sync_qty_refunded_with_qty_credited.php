<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('order_items')
            ->where('qty_credited', '>', 0)
            ->update(['qty_refunded' => DB::raw('qty_credited')]);
    }

    public function down(): void
    {
        // No reversible data fix - qty_refunded remains as synced
    }
};
