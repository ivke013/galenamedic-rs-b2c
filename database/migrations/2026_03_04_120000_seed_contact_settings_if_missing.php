<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seed default contact settings (empty strings) so ContactSettings can load.
     */
    public function up(): void
    {
        $exists = DB::table('settings')->where('group', 'contact')->exists();
        if ($exists) {
            return;
        }

        $now = now();
        $defaults = [
            'phone_mobile', 'phone_fixed', 'phone_fax', 'email', 'address',
            'facebook_url', 'instagram_url', 'twitter_url', 'linkedin_url', 'youtube_url',
        ];
        $rows = [];
        foreach ($defaults as $name) {
            $rows[] = [
                'group' => 'contact',
                'name' => $name,
                'payload' => json_encode(''),
                'locked' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('settings')->insert($rows);
    }

    public function down(): void
    {
        DB::table('settings')->where('group', 'contact')->delete();
    }
};
