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
            Permission::create(['name' => $permission]);
        }

        // Create roles
        $admin = Role::create(['name' => 'admin']);
        $manager = Role::create(['name' => 'manager']);
        $customer = Role::create(['name' => 'customer']);

        // Assign permissions to roles
        $admin->givePermissionTo(Permission::all());
        
        $manager->givePermissionTo([
            'catalog.*',
            'orders.*',
            'cms.*',
            'media.*',
            'reviews.*',
            'blog.*',
        ]);
        
        // Note: plugins.* permissions are only for admin role
    }
}
