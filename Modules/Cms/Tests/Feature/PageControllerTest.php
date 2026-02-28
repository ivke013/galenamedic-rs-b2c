<?php

namespace Modules\Cms\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Modules\Cms\App\Models\Page;
use Modules\Cms\Tests\TestCase;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;

class PageControllerTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Theme::set('admin-default');
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        Store::create([
            'name' => 'Default',
            'domain' => 'localhost',
            'code' => 'DEFAULT',
            'is_active' => true,
            'is_default' => true,
        ]);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    public function test_index_requires_permission(): void
    {
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('cms.admin.pages.index'));

        $response->assertForbidden();
    }

    public function test_index_shows_pages_list(): void
    {
        Page::create([
            'title' => 'About Page',
            'slug' => 'about',
            'status' => Page::STATUS_PUBLISHED,
            'content' => '<p>About</p>',
        ]);

        $response = $this->actingAs($this->admin)->get(route('cms.admin.pages.index'));

        $response->assertOk();
        $response->assertSee('About Page');
        $response->assertSee('about');
    }

    public function test_create_form_requires_permission(): void
    {
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('cms.admin.pages.create'));

        $response->assertForbidden();
    }

    public function test_create_form_renders(): void
    {
        $response = $this->actingAs($this->admin)->get(route('cms.admin.pages.create'));

        $response->assertOk();
        $response->assertSee(__('cms::cms.create_page'), false);
    }

    public function test_store_creates_page(): void
    {
        $response = $this->actingAs($this->admin)->post(route('cms.admin.pages.store'), [
            'store_id' => '',
            'title' => 'New Page',
            'slug' => 'new-page',
            'status' => Page::STATUS_PUBLISHED,
            'content' => '<p>Content</p>',
        ]);

        $response->assertRedirect(route('cms.admin.pages.index'));
        $this->assertDatabaseHas('cms_pages', ['slug' => 'new-page', 'title' => 'New Page']);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('cms.admin.pages.store'), []);

        $response->assertSessionHasErrors(['title', 'slug', 'status']);
    }

    public function test_store_validates_status_enum(): void
    {
        $response = $this->actingAs($this->admin)->post(route('cms.admin.pages.store'), [
            'store_id' => '',
            'title' => 'Invalid Status',
            'slug' => 'invalid-status',
            'status' => 'invalid',
            'content' => null,
        ]);

        $response->assertSessionHasErrors(['status']);
    }

    public function test_edit_form_shows_page(): void
    {
        $page = Page::create([
            'title' => 'Edit Me Page',
            'slug' => 'edit-me',
            'status' => Page::STATUS_PUBLISHED,
            'content' => 'Edit content',
        ]);

        $response = $this->actingAs($this->admin)->get(route('cms.admin.pages.edit', $page));

        $response->assertOk();
        $response->assertSee('Edit Me Page');
        $response->assertSee('edit-me');
    }

    public function test_edit_form_requires_permission(): void
    {
        $page = Page::create([
            'title' => 'Test Page',
            'slug' => 'test-page-perm',
            'status' => Page::STATUS_DRAFT,
            'content' => null,
        ]);
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('cms.admin.pages.edit', $page));

        $response->assertForbidden();
    }

    public function test_update_modifies_page(): void
    {
        $page = Page::create([
            'title' => 'Original Title',
            'slug' => 'update-page',
            'status' => Page::STATUS_DRAFT,
            'content' => 'Original content',
        ]);

        $response = $this->actingAs($this->admin)->put(route('cms.admin.pages.update', $page), [
            'store_id' => '',
            'title' => 'Updated Title',
            'slug' => 'update-page',
            'status' => Page::STATUS_PUBLISHED,
            'content' => 'Updated content',
        ]);

        $response->assertRedirect(route('cms.admin.pages.index'));
        $page->refresh();
        $this->assertEquals('Updated Title', $page->title);
        $this->assertEquals('Updated content', $page->content);
    }

    public function test_destroy_deletes_page(): void
    {
        $page = Page::create([
            'title' => 'To Delete Page',
            'slug' => 'to-delete-page',
            'status' => Page::STATUS_DRAFT,
            'content' => null,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('cms.admin.pages.destroy', $page));

        $response->assertRedirect(route('cms.admin.pages.index'));
        $this->assertSoftDeleted('cms_pages', ['id' => $page->id]);
    }

    public function test_destroy_requires_permission(): void
    {
        $page = Page::create([
            'title' => 'Test Page',
            'slug' => 'test-page-destroy',
            'status' => Page::STATUS_DRAFT,
            'content' => null,
        ]);
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->delete(route('cms.admin.pages.destroy', $page));

        $response->assertForbidden();
        $this->assertDatabaseHas('cms_pages', ['id' => $page->id]);
    }

    public function test_preview_renders_page(): void
    {
        $page = Page::create([
            'title' => 'Preview Page',
            'slug' => 'preview-page',
            'status' => Page::STATUS_DRAFT,
            'content' => '<p>Preview content</p>',
        ]);

        $response = $this->actingAs($this->admin)->get(route('cms.admin.pages.preview', $page));

        $response->assertOk();
        $response->assertSee('Preview Page');
        $response->assertSee('Preview content');
    }

    public function test_preview_requires_permission(): void
    {
        $page = Page::create([
            'title' => 'Preview Perm Page',
            'slug' => 'preview-perm-page',
            'status' => Page::STATUS_DRAFT,
            'content' => null,
        ]);
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('cms.admin.pages.preview', $page));

        $response->assertForbidden();
    }

    public function test_check_slug_returns_available_for_empty(): void
    {
        $response = $this->actingAs($this->admin)->get(route('cms.admin.pages.check-slug', ['slug' => '']));

        $response->assertOk();
        $response->assertJson(['available' => true]);
    }

    public function test_check_slug_returns_available_for_new_slug(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->get(route('cms.admin.pages.check-slug', [
            'slug' => 'brand-new-slug',
            'store_id' => $store->id,
        ]));

        $response->assertOk();
        $response->assertJson(['available' => true]);
    }
}
