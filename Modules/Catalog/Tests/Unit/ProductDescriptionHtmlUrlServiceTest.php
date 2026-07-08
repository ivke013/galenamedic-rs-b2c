<?php

namespace Modules\Catalog\Tests\Unit;

use Modules\Catalog\App\Services\ProductDescriptionHtmlUrlService;
use Tests\TestCase;

class ProductDescriptionHtmlUrlServiceTest extends TestCase
{
    public function test_to_storage_relative_url_from_localhost(): void
    {
        $url = 'http://127.0.0.1:8000/storage/media/images/2026/05/test.png';
        $this->assertSame('/storage/media/images/2026/05/test.png', ProductDescriptionHtmlUrlService::toStorageRelativeUrl($url));
    }

    public function test_to_storage_relative_url_keeps_already_relative(): void
    {
        $url = '/storage/media/images/test.png';
        $this->assertSame($url, ProductDescriptionHtmlUrlService::toStorageRelativeUrl($url));
    }

    public function test_to_storage_relative_url_keeps_external(): void
    {
        $url = 'https://cdn.example.com/assets/photo.jpg';
        $this->assertSame($url, ProductDescriptionHtmlUrlService::toStorageRelativeUrl($url));
    }

    public function test_normalize_for_storage_in_html(): void
    {
        $html = '<p>Text</p><img src="http://127.0.0.1:8000/storage/media/images/x.png" style="width:100px;">';
        $out = ProductDescriptionHtmlUrlService::normalizeForStorage($html);
        $this->assertStringContainsString('src="/storage/media/images/x.png"', $out);
        $this->assertStringNotContainsString('127.0.0.1', $out);
    }

    public function test_resolve_for_display_fixes_legacy_host(): void
    {
        $html = '<img src="http://127.0.0.1:8000/storage/media/images/x.png">';
        $out = ProductDescriptionHtmlUrlService::resolveForDisplay($html);
        $this->assertSame('<img src="/storage/media/images/x.png">', $out);
    }
}
