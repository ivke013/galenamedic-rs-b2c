<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

/**
 * Seeder za Catalog modul – permisije za kategorije.
 * Kreira: catalog.categories.view, create, update, delete, restore
 */
class CatalogPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'catalog.categories.view',
            'catalog.categories.create',
            'catalog.categories.update',
            'catalog.categories.delete',
            'catalog.categories.restore',
            'catalog.questions.view',
            'catalog.questions.answer',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
