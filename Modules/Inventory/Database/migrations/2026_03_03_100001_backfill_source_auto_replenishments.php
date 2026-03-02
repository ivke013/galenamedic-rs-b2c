<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('inventory_replenishment_orders')
            ->where('notes', 'like', 'Auto-generated%')
            ->update(['source' => 'auto']);
    }

    public function down(): void
    {
        DB::table('inventory_replenishment_orders')
            ->where('notes', 'like', 'Auto-generated%')
            ->update(['source' => 'manual']);
    }
};
