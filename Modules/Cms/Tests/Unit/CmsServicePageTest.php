<?php

namespace Modules\Cms\Tests\Unit;

use Modules\Cms\App\Models\Page;
use Modules\Cms\App\Services\CmsService;
use Modules\Cms\Tests\TestCase;
use Modules\Store\App\Models\Store;

class CmsServicePageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        Store::create([
            'name' => 'Default Store',
            'domain' => 'localhost',
            'code' => 'DEFAULT',
            'is_active' => true,
        ]);
    }

    protected function createService(): CmsService
    {
        return app(CmsService::class);
    }

    public function test_find_page_by_slug_returns_page(): void
    {
        Page::create([
            'title' => 'About',
            'slug' => 'about',
            'status' => Page::STATUS_PUBLISHED,
            'content' => '<p>About content</p>',
        ]);

        $service = $this->createService();
        $page = $service->findPageBySlug('about');

        $this->assertNotNull($page);
        $this->assertEquals('about', $page->slug);
        $this->assertEquals('<p>About content</p>', $page->content);
    }

    public function test_find_page_by_slug_trims_slashes(): void
    {
        Page::create([
            'title' => 'Contact',
            'slug' => 'contact',
            'status' => Page::STATUS_PUBLISHED,
            'content' => null,
        ]);

        $service = $this->createService();
        $page = $service->findPageBySlug('/contact/');

        $this->assertNotNull($page);
        $this->assertEquals('contact', $page->slug);
    }

    public function test_find_page_by_slug_returns_null_for_empty(): void
    {
        $service = $this->createService();
        $this->assertNull($service->findPageBySlug(''));
        $this->assertNull($service->findPageBySlug('/'));
    }

    public function test_find_page_by_slug_returns_null_for_missing(): void
    {
        $service = $this->createService();
        $this->assertNull($service->findPageBySlug('non-existent'));
    }

    public function test_find_page_by_id(): void
    {
        $page = Page::create([
            'title' => 'Find By Id',
            'slug' => 'find-by-id',
            'status' => Page::STATUS_PUBLISHED,
            'content' => null,
        ]);

        $service = $this->createService();
        $found = $service->findPageById($page->id);

        $this->assertNotNull($found);
        $this->assertEquals($page->id, $found->id);
    }

    public function test_find_page_by_id_returns_null_for_missing(): void
    {
        $service = $this->createService();
        $this->assertNull($service->findPageById(99999));
    }

    public function test_create_page_creates_page_and_revision(): void
    {
        $store = Store::first();
        $service = $this->createService();

        $page = $service->createPage([
            'store_id' => $store->id,
            'title' => 'New Page',
            'slug' => 'new-page',
            'status' => Page::STATUS_PUBLISHED,
            'content' => '<p>New content</p>',
        ]);

        $this->assertDatabaseHas('cms_pages', ['slug' => 'new-page']);
        $this->assertDatabaseHas('cms_page_revisions', ['cms_page_id' => $page->id]);
    }

    public function test_update_page_modifies_page(): void
    {
        $page = Page::create([
            'title' => 'Original',
            'slug' => 'original-page',
            'status' => Page::STATUS_DRAFT,
            'content' => 'Original content',
        ]);

        $service = $this->createService();
        $result = $service->updatePage($page, [
            'title' => 'Updated',
            'slug' => 'original-page',
            'status' => Page::STATUS_PUBLISHED,
            'content' => 'Updated content',
        ]);

        $page->refresh();
        $this->assertEquals('Updated', $page->title);
        $this->assertEquals('Updated content', $page->content);
        $this->assertEquals(Page::STATUS_PUBLISHED, $page->status);
    }

    public function test_delete_page_removes_page(): void
    {
        $page = Page::create([
            'title' => 'To Delete',
            'slug' => 'to-delete',
            'status' => Page::STATUS_DRAFT,
            'content' => null,
        ]);

        $service = $this->createService();
        $service->deletePage($page);

        $this->assertSoftDeleted('cms_pages', ['id' => $page->id]);
    }

    public function test_find_page_by_slug_with_store_prefers_store_page(): void
    {
        $store = Store::first();
        Page::create([
            'title' => 'Global Page',
            'slug' => 'shared-slug',
            'status' => Page::STATUS_PUBLISHED,
            'store_id' => null,
            'content' => 'Global content',
        ]);

        Page::create([
            'store_id' => $store->id,
            'title' => 'Store Page',
            'slug' => 'shared-slug',
            'status' => Page::STATUS_PUBLISHED,
            'content' => 'Store content',
        ]);

        $service = $this->createService();
        $page = $service->findPageBySlug('shared-slug', $store->id);

        $this->assertNotNull($page);
        $this->assertEquals($store->id, $page->store_id);
        $this->assertEquals('Store content', $page->content);
    }
}
