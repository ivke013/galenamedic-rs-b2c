<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Update existing credit memos to sequential numbers: CM-00001, CM-00002, ...
     * ordered by id (oldest first).
     */
    public function up(): void
    {
        $rows = DB::table('credit_memos')->orderBy('id')->get(['id', 'number']);
        $seq = 1;
        foreach ($rows as $row) {
            $newNumber = 'CM-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            DB::table('credit_memos')->where('id', $row->id)->update(['number' => $newNumber]);
            $seq++;
        }
    }

    /**
     * Reverse: cannot restore original numbers. No-op.
     */
    public function down(): void
    {
        // Original numbers are lost; cannot reverse
    }
};
