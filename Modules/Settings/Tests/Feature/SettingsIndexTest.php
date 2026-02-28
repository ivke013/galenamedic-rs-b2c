<?php

namespace Modules\Settings\Tests\Feature;

use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Settings\Database\Seeders\SettingsDefaultsSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingsIndexTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Store::create([
            'name' => 'Default',
            'domain' => 'localhost',
            'code' => 'DEFAULT',
            'is_active' => true,
            'is_default' => true,
            'locale' => 'en',
            'timezone' => 'UTC',
        ]);
        Theme::set('admin-default');
        $this->seed(SettingsDefaultsSeeder::class);
        $role = Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Permission::create(['name' => 'settings.localization.*', 'guard_name' => 'web']);
        $role->givePermissionTo('settings.localization.*');
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_settings_index_requires_auth(): void
    {
        $response = $this->get(route('admin.settings.index'));
        $response->assertRedirect();
    }

    public function test_settings_index_renders_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.index'));
        $response->assertOk();
        $response->assertViewIs('settings::index');
    }

    public function test_theme_settings_route_does_not_exist(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.settings.theme.index'));
    }
}
