<?php

namespace Modules\Settings\Tests\Feature;

use App\Settings\PageAssignmentSettings;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Cms\App\Models\Page;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Settings\Database\Seeders\SettingsDefaultsSeeder;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PageAssignmentSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Theme::set('admin-default');
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(SettingsDefaultsSeeder::class);

        Store::firstOrCreate(
            ['code' => 'DEFAULT'],
            [
                'name' => 'Default',
                'domain' => 'localhost',
                'code' => 'DEFAULT',
                'is_active' => true,
                'is_default' => true,
                'locale' => 'en',
                'timezone' => 'UTC',
            ]
        );

        $perm = Permission::firstOrCreate(['name' => 'settings.page_assignment.*', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        if (! $role->hasPermissionTo($perm)) {
            $role->givePermissionTo($perm);
        }

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    public function test_page_assignment_index_requires_auth(): void
    {
        $response = $this->get(route('admin.settings.page-assignment.index'));
        $response->assertRedirect();
    }

    public function test_page_assignment_index_requires_permission(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('admin.settings.page-assignment.index'));
        $response->assertForbidden();
    }

    public function test_page_assignment_index_renders_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.settings.page-assignment.index'));
        $response->assertOk();
        $response->assertViewIs('settings::page-assignment.index');
        $response->assertViewHas(['settings', 'pages']);
    }

    public function test_page_assignment_update_saves_settings(): void
    {
        $page = Page::create([
            'store_id' => null,
            'title' => 'Home',
            'slug' => 'home',
            'status' => Page::STATUS_PUBLISHED,
            'content' => '<p>Welcome</p>',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.settings.page-assignment.update'), [
            'homepage_page_id' => (string) $page->id,
            'contact_page_id' => '',
            'about_page_id' => '',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $settings = app(PageAssignmentSettings::class);
        $this->assertSame($page->id, $settings->homepage_page_id);
        $this->assertNull($settings->contact_page_id);
        $this->assertNull($settings->about_page_id);
    }

    public function test_page_assignment_update_validates_page_exists(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.settings.page-assignment.update'), [
            'homepage_page_id' => '99999',
            'contact_page_id' => '',
            'about_page_id' => '',
        ]);

        $response->assertSessionHasErrors('homepage_page_id');
    }
}
