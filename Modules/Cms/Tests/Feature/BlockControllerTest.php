<?php

namespace Modules\Cms\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Modules\Cms\App\Models\Block;
use Modules\Cms\Tests\TestCase;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;

class BlockControllerTest extends TestCase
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

        $response = $this->actingAs($userNoPermission)->get(route('cms.admin.blocks.index'));

        $response->assertForbidden();
    }

    public function test_index_shows_blocks_list(): void
    {
        Block::create([
            'title' => 'Header Block',
            'identifier' => 'header-block',
            'status' => Block::STATUS_ENABLED,
            'content' => '<header>Header</header>',
        ]);

        $response = $this->actingAs($this->admin)->get(route('cms.admin.blocks.index'));

        $response->assertOk();
        $response->assertSee('Header Block');
        $response->assertSee('header-block');
    }

    public function test_create_form_requires_permission(): void
    {
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('cms.admin.blocks.create'));

        $response->assertForbidden();
    }

    public function test_create_form_renders(): void
    {
        $response = $this->actingAs($this->admin)->get(route('cms.admin.blocks.create'));

        $response->assertOk();
        $response->assertSee(__('cms::cms.create_block'), false);
    }

    public function test_store_creates_block(): void
    {
        $response = $this->actingAs($this->admin)->post(route('cms.admin.blocks.store'), [
            'store_id' => '',
            'title' => 'New Block',
            'identifier' => 'new-block',
            'status' => Block::STATUS_ENABLED,
            'content' => '<p>Content</p>',
        ]);

        $response->assertRedirect(route('cms.admin.blocks.index'));
        $this->assertDatabaseHas('cms_blocks', ['identifier' => 'new-block', 'title' => 'New Block']);
    }

    public function test_store_with_create_and_new_redirects_to_create(): void
    {
        $response = $this->actingAs($this->admin)->post(route('cms.admin.blocks.store'), [
            'store_id' => '',
            'title' => 'Another Block',
            'identifier' => 'another-block',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
            'create_and_new' => '1',
        ]);

        $response->assertRedirect(route('cms.admin.blocks.create'));
        $this->assertDatabaseHas('cms_blocks', ['identifier' => 'another-block']);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('cms.admin.blocks.store'), []);

        $response->assertSessionHasErrors(['title', 'identifier', 'status']);
    }

    public function test_store_validates_identifier_format(): void
    {
        $response = $this->actingAs($this->admin)->post(route('cms.admin.blocks.store'), [
            'store_id' => '',
            'title' => 'Invalid',
            'identifier' => 'invalid space!',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
        ]);

        $response->assertSessionHasErrors(['identifier']);
    }

    public function test_store_validates_unique_identifier(): void
    {
        Block::create([
            'title' => 'Existing',
            'identifier' => 'existing-block',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
        ]);

        $response = $this->actingAs($this->admin)->post(route('cms.admin.blocks.store'), [
            'store_id' => '',
            'title' => 'Duplicate',
            'identifier' => 'existing-block',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
        ]);

        $response->assertSessionHasErrors(['identifier']);
    }

    public function test_edit_form_shows_block(): void
    {
        $block = Block::create([
            'title' => 'Edit Me Block',
            'identifier' => 'edit-me-block',
            'status' => Block::STATUS_ENABLED,
            'content' => 'Edit content',
        ]);

        $response = $this->actingAs($this->admin)->get(route('cms.admin.blocks.edit', $block));

        $response->assertOk();
        $response->assertSee('Edit Me Block');
        $response->assertSee('edit-me-block');
    }

    public function test_edit_form_requires_permission(): void
    {
        $block = Block::create([
            'title' => 'Test Block',
            'identifier' => 'test-block-perm',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
        ]);
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('cms.admin.blocks.edit', $block));

        $response->assertForbidden();
    }

    public function test_update_modifies_block(): void
    {
        $block = Block::create([
            'title' => 'Original Title',
            'identifier' => 'update-block',
            'status' => Block::STATUS_ENABLED,
            'content' => 'Original content',
        ]);

        $response = $this->actingAs($this->admin)->put(route('cms.admin.blocks.update', $block), [
            'store_id' => '',
            'title' => 'Updated Title',
            'identifier' => 'update-block',
            'status' => Block::STATUS_DISABLED,
            'content' => 'Updated content',
        ]);

        $response->assertRedirect(route('cms.admin.blocks.index'));
        $block->refresh();
        $this->assertEquals('Updated Title', $block->title);
        $this->assertEquals('Updated content', $block->content);
        $this->assertEquals(Block::STATUS_DISABLED, $block->status);
    }

    public function test_destroy_deletes_block(): void
    {
        $block = Block::create([
            'title' => 'To Delete Block',
            'identifier' => 'to-delete-block',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('cms.admin.blocks.destroy', $block));

        $response->assertRedirect(route('cms.admin.blocks.index'));
        $this->assertSoftDeleted('cms_blocks', ['id' => $block->id]);
    }

    public function test_destroy_requires_permission(): void
    {
        $block = Block::create([
            'title' => 'Test Block',
            'identifier' => 'test-block-destroy',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
        ]);
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->delete(route('cms.admin.blocks.destroy', $block));

        $response->assertForbidden();
        $this->assertDatabaseHas('cms_blocks', ['id' => $block->id]);
    }

    public function test_list_returns_json_with_enabled_blocks(): void
    {
        Block::create([
            'title' => 'List Block',
            'identifier' => 'list-block',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
        ]);
        Block::create([
            'title' => 'Disabled Block',
            'identifier' => 'disabled-list-block',
            'status' => Block::STATUS_DISABLED,
            'content' => null,
        ]);

        $response = $this->actingAs($this->admin)->get(route('cms.admin.pages.blocks-list'));

        $response->assertOk();
        $response->assertJsonStructure(['blocks']);
        $data = $response->json('blocks');
        $identifiers = array_column($data, 'identifier');
        $this->assertContains('list-block', $identifiers);
        $this->assertNotContains('disabled-list-block', $identifiers);
    }

    public function test_list_requires_permission(): void
    {
        $userNoPermission = User::factory()->create();

        $response = $this->actingAs($userNoPermission)->get(route('cms.admin.pages.blocks-list'));

        $response->assertForbidden();
    }

    public function test_check_identifier_returns_available_for_empty(): void
    {
        $response = $this->actingAs($this->admin)->get(route('cms.admin.blocks.check-identifier', ['identifier' => '']));

        $response->assertOk();
        $response->assertJson(['available' => true]);
    }

    public function test_check_identifier_returns_available_for_new(): void
    {
        $response = $this->actingAs($this->admin)->get(route('cms.admin.blocks.check-identifier', ['identifier' => 'brand-new-identifier']));

        $response->assertOk();
        $response->assertJson(['available' => true]);
    }

    public function test_check_identifier_returns_unavailable_when_taken(): void
    {
        Block::create([
            'title' => 'Taken',
            'identifier' => 'taken-identifier',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
        ]);

        $response = $this->actingAs($this->admin)->get(route('cms.admin.blocks.check-identifier', ['identifier' => 'taken-identifier']));

        $response->assertOk();
        $response->assertJson(['available' => false]);
    }

    public function test_check_identifier_returns_available_when_excluding_current_block(): void
    {
        $block = Block::create([
            'title' => 'Current Block',
            'identifier' => 'current-block-id',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
        ]);

        $response = $this->actingAs($this->admin)->get(route('cms.admin.blocks.check-identifier', [
            'identifier' => 'current-block-id',
            'exclude_block_id' => $block->id,
        ]));

        $response->assertOk();
        $response->assertJson(['available' => true]);
    }
}
