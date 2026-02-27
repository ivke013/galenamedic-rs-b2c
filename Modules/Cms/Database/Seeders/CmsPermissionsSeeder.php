<?php

namespace Modules\Cms\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class CmsPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'cms.pages.view',
            'cms.pages.create',
            'cms.pages.update',
            'cms.pages.delete',
            'cms.blocks.view',
            'cms.blocks.create',
            'cms.blocks.update',
            'cms.blocks.delete',
            'cms.media.view',
            'cms.media.upload',
            'cms.media.delete',
            'cms.menus.view',
            'cms.menus.create',
            'cms.menus.update',
            'cms.menus.delete',
            'seo.redirects.view',
            'seo.redirects.create',
            'seo.redirects.update',
            'seo.redirects.delete',
            'seo.sitemap.view',
            'seo.sitemap.regenerate',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
    }
}
