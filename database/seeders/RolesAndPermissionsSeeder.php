<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * RolesAndPermissionsSeeder – uloge i dozvole za postojeće module:
 * UserManager (users, roles), UserProfile, Settings.
 * Admin može da upravlja Admin/Super Admin korisnicima samo ako Super Admin
 * dodeli odgovarajuće dozvole (users.admin.*, users.super_admin.*).
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Store modul – permisije se kreiraju u modulu
        if (class_exists(\Modules\Store\Database\Seeders\StorePermissionsSeeder::class)) {
            $this->call(\Modules\Store\Database\Seeders\StorePermissionsSeeder::class);
        }

        // Theme modul – permisije
        if (class_exists(\Modules\Theme\Database\Seeders\ThemePermissionsSeeder::class)) {
            $this->call(\Modules\Theme\Database\Seeders\ThemePermissionsSeeder::class);
        }

        // Catalog modul – permisije za kategorije
        if (class_exists(\Modules\Catalog\Database\Seeders\CatalogPermissionsSeeder::class)) {
            $this->call(\Modules\Catalog\Database\Seeders\CatalogPermissionsSeeder::class);
        }

        // CMS modul – permisije
        if (class_exists(\Modules\Cms\Database\Seeders\CmsPermissionsSeeder::class)) {
            $this->call(\Modules\Cms\Database\Seeders\CmsPermissionsSeeder::class);
        }

        // Inventory modul – permisije
        if (class_exists(\Modules\Inventory\Database\Seeders\InventoryPermissionsSeeder::class)) {
            $this->call(\Modules\Inventory\Database\Seeders\InventoryPermissionsSeeder::class);
        }

        $permissions = [
            // Users (UserManager)
            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            // Admin / Super Admin management (Super Admin bira da li Admin može da ih kreira/izmeni/obriše/pregleda)
            'admin_management.admin.view',
            'admin_management.admin.create',
            'admin_management.admin.update',
            'admin_management.admin.delete',
            'admin_management.super_admin.view',
            'admin_management.super_admin.create',

            // Roles & permissions
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'permissions.view',
            'permissions.create',
            'permissions.update',
            'permissions.delete',

            // Store modul kreira svoje permisije preko StorePermissionsSeeder

            // Settings
            'settings.payments.*',
            'settings.shipping.*',
            'settings.seo.*',
            'settings.notifications.*',
            'settings.localization.*',
            'settings.contact.*',
            'settings.page_assignment.*',
            'settings.redirects.*',

            // Theme
            'themes.manage',

            // Orders (admin / manager / support)
            'orders.view',
            'orders.manage',
            'orders.add_note',

            // Customers
            'customers.view',
            'customers.manage',

            // Inventory
            'inventory.view',
            'inventory.manage',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Ukloni stare dozvole koje više ne postoje (plugins, reviews) – cms, media, orders ostaju
        // Note: cms.blog.* su validne CMS blog dozvole
        Permission::where('guard_name', 'web')
            ->where(function ($q) {
                $q->where('name', 'like', 'plugins.%')
                    ->orWhere('name', 'like', 'reviews.%');
            })
            ->delete();

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $managerRole = Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']);

        // Super Admin: sve dozvole
        $superAdmin->syncPermissions(Permission::where('guard_name', 'web')->pluck('name'));

        // Admin: users, roles, permissions, settings, catalog, cms; NEMA admin/super_admin dozvole po defaultu
        $adminBasePermissions = [
            'users.view', 'users.create', 'users.update', 'users.delete',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete',
            'permissions.view', 'permissions.create', 'permissions.update', 'permissions.delete',
            'settings.payments.*', 'settings.shipping.*',
            'settings.seo.*', 'settings.notifications.*', 'settings.localization.*', 'settings.contact.*', 'settings.page_assignment.*', 'settings.redirects.*',
            'themes.manage',
            'catalog.categories.view', 'catalog.categories.create', 'catalog.categories.update', 'catalog.categories.delete', 'catalog.categories.restore',
            'orders.view', 'orders.manage', 'orders.add_note',
            'customers.view', 'customers.manage',
            'inventory.view', 'inventory.manage',
            'cms.pages.view', 'cms.pages.create', 'cms.pages.update', 'cms.pages.delete',
            'cms.blocks.view', 'cms.blocks.create', 'cms.blocks.update', 'cms.blocks.delete',
            'cms.media.view', 'cms.media.upload', 'cms.media.delete',
            'cms.menus.view', 'cms.menus.create', 'cms.menus.update', 'cms.menus.delete',
            'seo.sitemap.view', 'seo.sitemap.regenerate',
            'cms.blog.view', 'cms.blog.create', 'cms.blog.update', 'cms.blog.delete',
            'cms.blog.categories.view', 'cms.blog.categories.create', 'cms.blog.categories.update', 'cms.blog.categories.delete',
            'cms.blog.tags.view', 'cms.blog.tags.create', 'cms.blog.tags.update', 'cms.blog.tags.delete',
        ];
        // Dinamički dodaj store permisije iz modula (StorePermissionsSeeder ih kreira)
        $storePermissions = Permission::where('guard_name', 'web')->where('name', 'like', 'stores.%')->pluck('name')->toArray();
        $adminBasePermissions = array_merge($adminBasePermissions, $storePermissions);
        $adminRole->syncPermissions($adminBasePermissions);

        // Manager: samo pregled korisnika i osnovne dozvole (ako treba)
        $managerRole->syncPermissions(['users.view']);

        // User: bez admin dozvola
        $userRole->syncPermissions([]);

        // Ukloni samo legacy uloge (tačno admin, manager, customer – mala slova), NE Admin/Manager
        $legacyNames = ['admin', 'manager', 'customer'];
        Role::where('guard_name', 'web')->get()->each(function (Role $r) use ($legacyNames) {
            if (in_array($r->name, $legacyNames, true)) {
                $r->users()->detach();
                $r->delete();
            }
        });

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
