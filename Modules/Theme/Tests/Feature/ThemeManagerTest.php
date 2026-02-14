<?php

namespace Modules\Theme\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Store\App\Models\Store;
use Modules\Theme\App\Models\Theme;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ThemeManagerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::create(['name' => 'themes.manage', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $role->givePermissionTo('themes.manage');

        $this->admin = User::factory()->create();
        $this->admin->assignRole($role);
    }

    public function test_themes_index_requires_auth(): void
    {
        $response = $this->get(route('admin.themes.index'));
        $response->assertRedirect();
    }

    public function test_themes_index_renders_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.themes.index'));
        $response->assertOk();
        $response->assertViewIs('theme::manager.index');
    }

    public function test_themes_index_denied_without_permission(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('admin.themes.index'));
        $response->assertForbidden();
    }

    public function test_builtin_themes_seeded(): void
    {
        $this->artisan('migrate', ['--force' => true]);

        $storefront = Theme::where('name', 'storefront-clasic')->first();
        $admin = Theme::where('name', 'admin-default')->first();

        $this->assertNotNull($storefront);
        $this->assertNotNull($admin);
        $this->assertSame('storefront', $storefront->type);
        $this->assertSame('admin', $admin->type);
    }
}
