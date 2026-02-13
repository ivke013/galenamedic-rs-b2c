<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Uklanja grup 'store' iz settings tabele (Prodavnica podešavanja uklonjena iz Settings modula).
     */
    public function up(): void
    {
        DB::table('settings')->where('group', 'store')->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $now = now();
        $defaults = [
            'store_name' => 'Store',
            'store_email' => 'store@example.com',
            'store_address' => '',
            'store_phone' => '',
            'currency' => 'RSD',
            'currency_symbol' => 'RSD',
            'tax_rate' => 20,
        ];
        foreach ($defaults as $name => $value) {
            DB::table('settings')->insert([
                'group' => 'store',
                'name' => $name,
                'payload' => json_encode($value),
                'locked' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
