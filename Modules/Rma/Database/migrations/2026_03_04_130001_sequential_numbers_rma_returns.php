<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Update existing RMA returns to sequential numbers: RMA-00001, RMA-00002, ...
     */
    public function up(): void
    {
        $rows = DB::table('rma_returns')->orderBy('id')->get(['id', 'number']);
        $seq = 1;
        foreach ($rows as $row) {
            $newNumber = 'RMA-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            DB::table('rma_returns')->where('id', $row->id)->update(['number' => $newNumber]);
            $seq++;
        }
    }

    public function down(): void
    {
        // Cannot restore original numbers
    }
};
