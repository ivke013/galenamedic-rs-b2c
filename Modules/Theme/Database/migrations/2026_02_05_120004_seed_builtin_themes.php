<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $builtin = [
            ['storefront-clasic', 'Storefront Clasic', 'storefront'],
            ['admin-default', 'Admin Default', 'admin'],
        ];

        $now = now();
        foreach ($builtin as [$name, $title, $type]) {
            if (!is_dir(base_path('themes/' . $name))) {
                continue;
            }
            $exists = DB::table('themes')->where('name', $name)->exists();
            if (!$exists) {
                DB::table('themes')->insert([
                    'name' => $name,
                    'title' => $title,
                    'version' => '1.0.0',
                    'author' => null,
                    'description' => null,
                    'path' => $name,
                    'thumbnail' => null,
                    'type' => $type,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('themes')->whereIn('name', ['storefront-clasic', 'admin-default'])->delete();
    }
};
