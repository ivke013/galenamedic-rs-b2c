<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add missing ContactSettings properties (email_support, working_hours) so Spatie can load the class.
     */
    public function up(): void
    {
        $missing = ['email_support', 'working_hours'];
        $now = now();

        foreach ($missing as $name) {
            $exists = DB::table('settings')
                ->where('group', 'contact')
                ->where('name', $name)
                ->exists();
            if (! $exists) {
                DB::table('settings')->insert([
                    'group' => 'contact',
                    'name' => $name,
                    'payload' => json_encode(null),
                    'locked' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('group', 'contact')
            ->whereIn('name', ['email_support', 'working_hours'])
            ->delete();
    }
};
