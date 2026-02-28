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
            'cms.blog.view',
            'cms.blog.create',
            'cms.blog.update',
            'cms.blog.delete',
            'cms.blog.categories.view',
            'cms.blog.categories.create',
            'cms.blog.categories.update',
            'cms.blog.categories.delete',
            'cms.blog.tags.view',
            'cms.blog.tags.create',
            'cms.blog.tags.update',
            'cms.blog.tags.delete',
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
