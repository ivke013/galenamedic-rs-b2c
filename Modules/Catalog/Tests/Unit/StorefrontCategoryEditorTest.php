<?php

namespace Modules\Catalog\Tests\Unit;

use Modules\Catalog\App\Support\StorefrontCategoryEditor;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StorefrontCategoryEditorTest extends TestCase
{
    public function test_guest_cannot_edit(): void
    {
        $this->assertFalse(StorefrontCategoryEditor::userCanEdit(null));
    }

    public function test_admin_can_edit(): void
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('Admin');

        $this->assertTrue(StorefrontCategoryEditor::userCanEdit($user));
    }

    public function test_super_admin_can_edit(): void
    {
        Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        $this->assertTrue(StorefrontCategoryEditor::userCanEdit($user));
    }

    public function test_manager_cannot_edit(): void
    {
        Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('Manager');

        $this->assertFalse(StorefrontCategoryEditor::userCanEdit($user));
    }
}
