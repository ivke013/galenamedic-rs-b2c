<?php

namespace Modules\Theme\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme as ThemeFacade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Store\App\Models\Store;
use Modules\Theme\App\Models\Theme;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ThemeCustomizerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--force' => true]);

        if (class_exists(ThemeFacade::class)) {
            ThemeFacade::set('admin-default');
        }

        Permission::create(['name' => 'themes.manage', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $role->givePermissionTo('themes.manage');

        $this->admin = User::factory()->create();
        $this->admin->assignRole($role);

        $this->store = Store::create([
            'name' => 'Test Store',
            'domain' => 'test.local',
            'code' => 'TS',
            'is_active' => true,
        ]);
    }

    public function test_storefront_customizer_requires_auth(): void
    {
        $theme = Theme::where('type', 'storefront')->first();
        $this->assertNotNull($theme);

        $response = $this->get(route('admin.themes.customizer', [
            'theme' => $theme->name,
            'store_id' => $this->store->id,
        ]));
        $response->assertRedirect();
    }

    public function test_storefront_customizer_renders_for_authorized_user(): void
    {
        $theme = Theme::where('type', 'storefront')->first();
        $this->assertNotNull($theme);

        $response = $this->actingAs($this->admin)->get(route('admin.themes.customizer', [
            'theme' => $theme->name,
        ]) . '?store_id=' . $this->store->id);

        $response->assertOk();
        $response->assertViewIs('theme::customizer.storefront');
    }

    public function test_update_storefront_customizer_saves_settings(): void
    {
        $theme = Theme::where('type', 'storefront')->first();
        $this->assertNotNull($theme);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.themes.customizer.update', $theme->name) . '?store_id=' . $this->store->id, [
                'custom_css' => 'body { color: red; }',
                'custom_js' => 'alert(1);',
            ]);

        $response->assertRedirect();

        $setting = \Modules\Theme\App\Models\StoreThemeSetting::where('store_id', $this->store->id)
            ->where('theme', $theme->name)
            ->first();

        $this->assertNotNull($setting);
        $this->assertSame('body { color: red; }', $setting->settings['custom_css'] ?? null);
    }

    public function test_admin_customizer_renders(): void
    {
        $theme = Theme::where('type', 'admin')->first();
        $this->assertNotNull($theme);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.themes.admin-customizer', $theme->name));

        $response->assertOk();
        $response->assertViewIs('theme::customizer.admin');
    }
}
