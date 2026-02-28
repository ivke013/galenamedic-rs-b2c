<?php

namespace Modules\Cms\Tests\Unit;

use Modules\Cms\App\Models\Page;
use Modules\Cms\App\Models\PageRevision;
use Modules\Cms\Tests\TestCase;
use Modules\Store\App\Models\Store;

class PageModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
    }

    public function test_page_can_be_created(): void
    {
        $page = Page::create([
            'title' => 'About Us',
            'slug' => 'about-us',
            'status' => Page::STATUS_PUBLISHED,
            'content' => '<p>About content</p>',
        ]);

        $this->assertDatabaseHas('cms_pages', ['slug' => 'about-us', 'title' => 'About Us']);
        $this->assertEquals(Page::STATUS_PUBLISHED, $page->status);
    }

    public function test_page_with_store(): void
    {
        $store = Store::create([
            'name' => 'Test Store',
            'domain' => 'test.local',
            'code' => 'TST',
            'is_active' => true,
        ]);

        $page = Page::create([
            'store_id' => $store->id,
            'title' => 'Store Page',
            'slug' => 'store-page',
            'status' => Page::STATUS_DRAFT,
            'content' => null,
        ]);

        $this->assertNotNull($page->store);
        $this->assertEquals($store->id, $page->store_id);
    }

    public function test_page_has_store_relation(): void
    {
        $store = Store::create([
            'name' => 'Relation Store',
            'domain' => 'relation.local',
            'code' => 'REL',
            'is_active' => true,
        ]);

        $page = Page::create([
            'store_id' => $store->id,
            'title' => 'Relation Page',
            'slug' => 'relation-page',
            'status' => Page::STATUS_PUBLISHED,
            'content' => null,
        ]);

        $this->assertNotNull($page->store);
        $this->assertEquals('Relation Store', $page->store->name);
    }

    public function test_page_fillable_attributes(): void
    {
        $page = new Page;
        $expected = [
            'store_id', 'title', 'slug', 'status', 'content', 'template_key',
            'publish_at', 'unpublish_at', 'meta_title', 'meta_description',
            'meta_robots', 'canonical_url', 'og_title', 'og_description',
        ];
        $this->assertEquals($expected, $page->getFillable());
    }

    public function test_page_uses_soft_deletes(): void
    {
        $page = Page::create([
            'title' => 'Soft Delete Page',
            'slug' => 'soft-delete-page',
            'status' => Page::STATUS_DRAFT,
            'content' => null,
        ]);

        $page->delete();
        $this->assertSoftDeleted('cms_pages', ['id' => $page->id]);
    }

    public function test_page_status_constants(): void
    {
        $this->assertEquals('draft', Page::STATUS_DRAFT);
        $this->assertEquals('published', Page::STATUS_PUBLISHED);
    }

    public function test_page_has_revisions_relation(): void
    {
        $page = Page::create([
            'title' => 'Revisions Page',
            'slug' => 'revisions-page',
            'status' => Page::STATUS_PUBLISHED,
            'content' => 'v1',
        ]);

        PageRevision::create([
            'cms_page_id' => $page->id,
            'data_json' => ['title' => 'Revisions Page', 'slug' => 'revisions-page', 'content' => 'v1'],
            'created_by' => null,
            'created_at' => now(),
        ]);

        $page->refresh();
        $this->assertCount(1, $page->revisions);
    }

    public function test_is_published_returns_true_for_published_page(): void
    {
        $page = Page::create([
            'title' => 'Published Page',
            'slug' => 'published-page',
            'status' => Page::STATUS_PUBLISHED,
            'content' => null,
        ]);

        $this->assertTrue($page->isPublished());
    }

    public function test_is_published_returns_false_for_draft(): void
    {
        $page = Page::create([
            'title' => 'Draft Page',
            'slug' => 'draft-page',
            'status' => Page::STATUS_DRAFT,
            'content' => null,
        ]);

        $this->assertFalse($page->isPublished());
    }

    public function test_is_published_returns_false_when_unpublish_at_passed(): void
    {
        $page = Page::create([
            'title' => 'Expired Page',
            'slug' => 'expired-page',
            'status' => Page::STATUS_PUBLISHED,
            'content' => null,
            'unpublish_at' => now()->subDay(),
        ]);

        $this->assertFalse($page->isPublished());
    }
}
