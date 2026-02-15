<?php

namespace Modules\Theme\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Theme\App\Models\Theme;

class ThemesSeeder extends Seeder
{
    public function run(): void
    {
        $builtin = [
            [
                'name' => 'storefront-clasic',
                'title' => 'Storefront Clasic',
                'version' => '1.0.0',
                'author' => null,
                'description' => null,
                'path' => 'storefront/storefront-clasic',
                'thumbnail' => null,
                'type' => 'storefront',
            ],
            [
                'name' => 'admin-default',
                'title' => 'Admin Default',
                'version' => '1.0.0',
                'author' => null,
                'description' => null,
                'path' => 'admin/admin-default',
                'thumbnail' => null,
                'type' => 'admin',
            ],
        ];

        foreach ($builtin as $data) {
            if (!is_dir(base_path('themes/' . $data['path']))) {
                continue;
            }
            Theme::firstOrCreate(
                ['name' => $data['name']],
                $data
            );
        }
    }
}
