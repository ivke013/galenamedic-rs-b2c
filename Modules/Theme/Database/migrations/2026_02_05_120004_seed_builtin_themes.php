<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $builtin = [
            ['storefront-clasic', 'Storefront Clasic', 'storefront', 'storefront/storefront-clasic'],
            ['admin-default', 'Admin Default', 'admin', 'admin/admin-default'],
        ];

        $now = now();
        foreach ($builtin as [$name, $title, $type, $path]) {
            if (!is_dir(base_path('themes/' . $path))) {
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
                    'path' => $path,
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
