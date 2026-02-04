<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

/**
 * RolesAndPermissionsSeeder - Roles (admin, manager, customer) i permissions za sve module
 * 
 * @package Database\Seeders
 */
class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // Catalog
            'catalog.view',
            'catalog.create',
            'catalog.update',
            'catalog.delete',
            
            // Orders
            'orders.view',
            'orders.create',
            'orders.update',
            'orders.delete',
            
            // Settings
            'settings.store.*',
            'settings.payments.*',
            'settings.shipping.*',
            'settings.theme.*',
            'settings.seo.*',
            'settings.notifications.*',
            'settings.localization.*',
            
            // CMS
            'cms.view',
            'cms.create',
            'cms.update',
            'cms.delete',
            
            // Media
            'media.view',
            'media.create',
            'media.update',
            'media.delete',
            
            // Plugins
            'plugins.view',
            'plugins.install',
            'plugins.uninstall',
            'plugins.enable',
            'plugins.disable',
            'plugins.update',
            
            // Reviews
            'reviews.view',
            'reviews.create',
            'reviews.update',
            'reviews.delete',
            'reviews.moderate', // Approve/reject reviews
            
            // Blog
            'blog.view',
            'blog.create',
            'blog.update',
            'blog.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create roles (admin, manager, customer)
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $manager = Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
        $customer = Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);

        // Admin: sve permisije
        $admin->syncPermissions(Permission::all());

        // Manager: catalog, orders, cms, media, reviews, blog (bez settings i plugins)
        $managerPermissions = array_filter($permissions, function ($name) {
            return preg_match('/^(catalog|orders|cms|media|reviews|blog)\./', $name);
        });
        $manager->syncPermissions($managerPermissions);

        // Customer: bez admin permisija (samo za front/storefront ako zatreba)
        // $customer->syncPermissions([]);
    }
}
