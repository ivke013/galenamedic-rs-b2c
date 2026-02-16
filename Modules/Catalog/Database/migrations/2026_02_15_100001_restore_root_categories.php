<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $default = DB::table('categories')->where('is_default', true)->first();
        if (!$default) {
            return;
        }

        // Restore root categories: those under default that should be roots (parent_id=null)
        DB::table('categories')
            ->where('parent_id', $default->id)
            ->update(['parent_id' => null]);
    }

    public function down(): void
    {
        // Revert: move roots under default again
        $default = DB::table('categories')->where('is_default', true)->first();
        if (!$default) {
            return;
        }

        DB::table('categories')
            ->whereNull('parent_id')
            ->where('id', '!=', $default->id)
            ->update(['parent_id' => $default->id]);
    }
};
