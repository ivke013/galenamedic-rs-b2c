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

        DB::table('categories')
            ->whereNull('parent_id')
            ->where('id', '!=', $default->id)
            ->update(['parent_id' => $default->id]);
    }

    public function down(): void
    {
        // Cannot reliably restore original parent_id
    }
};
