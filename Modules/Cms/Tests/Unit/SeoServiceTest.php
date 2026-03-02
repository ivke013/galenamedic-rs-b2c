<?php

namespace Modules\Cms\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Cms\App\Models\Page;
use Modules\Cms\App\Services\SeoService;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Tests\TestCase;

/**
 * Unit tests for SeoService sitemap generation.
 * Uses testing database (sqlite :memory: or configured test DB), not b2c.
 */
class SeoServiceTest extends TestCase
{
    use RefreshDatabase;

    private SeoService $seoService;
    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertDatabaseConnectionIsTesting();

        Storage::fake('public');

        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);

        $this->store = Store::first();
        $this->seoService = app(SeoService::class);
    }

    private function assertDatabaseConnectionIsTesting(): void
    {
        $this->assertSame('testing', config('database.default'), 'Tests must use testing DB connection');
    }

    public function test_generate_sitemap_returns_xml_string(): void
    {
        $xml = $this->seoService->generateSitemap($this->store->id);

        $this->assertIsString($xml);
        $this->assertStringContainsString('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        $this->assertStringContainsString('<sitemapindex', $xml);
        $this->assertStringContainsString('</sitemapindex>', $xml);
    }

    public function test_generate_sitemap_creates_index_file(): void
    {
        $this->seoService->generateSitemap($this->store->id);

        $indexFilename = 'sitemap-' . $this->store->id . '_index.xml';
        $this->assertTrue(Storage::disk('public')->exists($indexFilename));
    }

    public function test_generate_sitemap_creates_pages_sitemap_with_homepage(): void
    {
        $this->seoService->generateSitemap($this->store->id);

        $pagesFilename = 'sitemap-' . $this->store->id . '_pages.xml';
        $this->assertTrue(Storage::disk('public')->exists($pagesFilename));

        $content = Storage::disk('public')->get($pagesFilename);
        $this->assertStringContainsString('<urlset', $content);
        $this->assertStringContainsString('<loc>', $content);
        $this->assertStringContainsString('</urlset>', $content);
        $this->assertStringContainsString('changefreq', $content);
        $this->assertStringContainsString('priority', $content);
    }

    public function test_generate_sitemap_index_references_sub_sitemaps(): void
    {
        $xml = $this->seoService->generateSitemap($this->store->id);

        $this->assertStringContainsString('sitemap-' . $this->store->id . '_pages.xml', $xml);
        $this->assertStringContainsString('<sitemap>', $xml);
        $this->assertStringContainsString('<lastmod>', $xml);
    }

    public function test_generate_sitemap_includes_listing_urls(): void
    {
        $this->seoService->generateSitemap($this->store->id);

        $pagesContent = Storage::disk('public')->get('sitemap-' . $this->store->id . '_pages.xml');
        $this->assertStringContainsString('/brendovi', $pagesContent);
        $this->assertStringContainsString('/pretraga', $pagesContent);
        $this->assertStringContainsString('/search', $pagesContent);
    }

    public function test_generate_sitemap_includes_published_cms_page(): void
    {
        Page::create([
            'store_id' => $this->store->id,
            'title' => 'Test Page',
            'slug' => 'test-page',
            'content' => 'Content',
            'status' => Page::STATUS_PUBLISHED,
        ]);

        $this->seoService->generateSitemap($this->store->id);

        $pagesContent = Storage::disk('public')->get('sitemap-' . $this->store->id . '_pages.xml');
        $this->assertStringContainsString('/test-page', $pagesContent);
    }

    public function test_generate_sitemap_excludes_draft_page(): void
    {
        Page::create([
            'store_id' => $this->store->id,
            'title' => 'Draft Page',
            'slug' => 'draft-page',
            'content' => 'Content',
            'status' => Page::STATUS_DRAFT,
        ]);

        $this->seoService->generateSitemap($this->store->id);

        $pagesContent = Storage::disk('public')->get('sitemap-' . $this->store->id . '_pages.xml');
        $this->assertStringNotContainsString('draft-page', $pagesContent);
    }

    public function test_generate_sitemap_valid_xml_structure(): void
    {
        $xml = $this->seoService->generateSitemap($this->store->id);

        $doc = @simplexml_load_string($xml);
        $this->assertNotFalse($doc, 'Index XML must be valid parseable XML');
        $this->assertStringContainsString('<sitemap>', $xml, 'Index must contain sitemap entries');
    }

    public function test_generate_sitemap_fails_for_invalid_store(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->seoService->generateSitemap(99999);
    }

    public function test_get_schema_organization_returns_array(): void
    {
        $schema = $this->seoService->getSchemaOrganization($this->store);

        $this->assertIsArray($schema);
        $this->assertArrayHasKey('@context', $schema);
        $this->assertArrayHasKey('@type', $schema);
        $this->assertSame('Organization', $schema['@type']);
        $this->assertSame($this->store->name, $schema['name']);
    }

    public function test_get_schema_organization_null_store_uses_app_name(): void
    {
        $schema = $this->seoService->getSchemaOrganization(null);

        $this->assertSame(config('app.name'), $schema['name']);
    }

    public function test_get_schema_web_site_returns_array(): void
    {
        $schema = $this->seoService->getSchemaWebSite($this->store);

        $this->assertIsArray($schema);
        $this->assertSame('WebSite', $schema['@type']);
    }

    public function test_get_schema_breadcrumb_returns_breadcrumb_list(): void
    {
        $items = [
            ['name' => 'Home', 'url' => 'https://example.com'],
            ['name' => 'Category', 'url' => 'https://example.com/cat'],
        ];

        $schema = $this->seoService->getSchemaBreadcrumb($items);

        $this->assertSame('BreadcrumbList', $schema['@type']);
        $this->assertCount(2, $schema['itemListElement']);
        $this->assertSame(1, $schema['itemListElement'][0]['position']);
        $this->assertSame('Home', $schema['itemListElement'][0]['name']);
    }
}
