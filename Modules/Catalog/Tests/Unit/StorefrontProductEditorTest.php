<?php

namespace Modules\Catalog\Tests\Unit;

use Modules\Catalog\App\Support\StorefrontProductEditor;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StorefrontProductEditorTest extends TestCase
{
    public function test_guest_cannot_edit(): void
    {
        $this->assertFalse(StorefrontProductEditor::userCanEdit(null));
    }

    public function test_customer_without_admin_role_cannot_edit(): void
    {
        $user = User::factory()->create();

        $this->assertFalse(StorefrontProductEditor::userCanEdit($user));
    }

    public function test_admin_can_edit(): void
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('Admin');

        $this->assertTrue(StorefrontProductEditor::userCanEdit($user));
    }

    public function test_super_admin_can_edit(): void
    {
        Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        $this->assertTrue(StorefrontProductEditor::userCanEdit($user));
    }

    public function test_manager_cannot_edit(): void
    {
        Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('Manager');

        $this->assertFalse(StorefrontProductEditor::userCanEdit($user));
    }
}
