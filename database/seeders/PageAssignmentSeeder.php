<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds default page_assignment settings (homepage_page_id, contact_page_id, about_page_id).
 * WordPress-style: which CMS pages are shown for /, contact, about.
 */
class PageAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        $exists = DB::table('settings')->where('group', 'page_assignment')->exists();
        if ($exists) {
            return;
        }

        $now = now();
        $defaults = [
            'homepage_page_id' => null,
            'contact_page_id' => null,
            'about_page_id' => null,
            'blog_page_id' => null,
        ];
        foreach ($defaults as $name => $value) {
            DB::table('settings')->insert([
                'group' => 'page_assignment',
                'name' => $name,
                'payload' => json_encode($value),
                'locked' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
