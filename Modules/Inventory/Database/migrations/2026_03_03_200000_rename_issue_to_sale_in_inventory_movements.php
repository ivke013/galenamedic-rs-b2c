<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('inventory_movements')
            ->where('type', 'issue')
            ->update(['type' => 'sale']);
    }

    public function down(): void
    {
        DB::table('inventory_movements')
            ->where('type', 'sale')
            ->update(['type' => 'issue']);
    }
};
