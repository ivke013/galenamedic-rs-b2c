<?php

namespace Modules\Cms\Tests\Unit;

use Modules\Cms\App\Models\Block;
use Modules\Cms\App\Services\CmsService;
use Modules\Cms\Tests\TestCase;
use Modules\Store\App\Models\Store;

class CmsServiceBlockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
    }

    protected function createService(): CmsService
    {
        return app(CmsService::class);
    }

    public function test_get_block_by_identifier_returns_enabled_block(): void
    {
        Block::create([
            'title' => 'Footer Block',
            'identifier' => 'footer-block',
            'status' => Block::STATUS_ENABLED,
            'content' => '<footer>Footer content</footer>',
        ]);

        $service = $this->createService();
        $block = $service->getBlockByIdentifier('footer-block');

        $this->assertNotNull($block);
        $this->assertEquals('footer-block', $block->identifier);
        $this->assertEquals('<footer>Footer content</footer>', $block->content);
    }

    public function test_get_block_by_identifier_returns_null_for_disabled_block(): void
    {
        Block::create([
            'title' => 'Disabled Block',
            'identifier' => 'disabled-block',
            'status' => Block::STATUS_DISABLED,
            'content' => 'Hidden',
        ]);

        $service = $this->createService();
        $block = $service->getBlockByIdentifier('disabled-block');

        $this->assertNull($block);
    }

    public function test_get_block_by_identifier_returns_null_for_missing_identifier(): void
    {
        $service = $this->createService();
        $block = $service->getBlockByIdentifier('non-existent-block');

        $this->assertNull($block);
    }

    public function test_get_block_by_identifier_with_store_id_returns_store_specific_block(): void
    {
        $store = Store::create([
            'name' => 'Store A',
            'domain' => 'storea.local',
            'code' => 'STA',
            'is_active' => true,
        ]);

        Block::create([
            'store_id' => $store->id,
            'title' => 'Store Block',
            'identifier' => 'store-specific-block',
            'status' => Block::STATUS_ENABLED,
            'content' => 'Store-specific content',
        ]);

        $service = $this->createService();
        $block = $service->getBlockByIdentifier('store-specific-block', $store->id);

        $this->assertNotNull($block);
        $this->assertEquals($store->id, $block->store_id);
        $this->assertEquals('Store-specific content', $block->content);
    }

    public function test_get_block_by_identifier_with_store_id_falls_back_to_global(): void
    {
        Block::create([
            'title' => 'Global Block',
            'identifier' => 'global-only-block',
            'status' => Block::STATUS_ENABLED,
            'store_id' => null,
            'content' => 'Global fallback',
        ]);

        $store = Store::create([
            'name' => 'Store B',
            'domain' => 'storeb.local',
            'code' => 'STB',
            'is_active' => true,
        ]);

        $service = $this->createService();
        $block = $service->getBlockByIdentifier('global-only-block', $store->id);

        $this->assertNotNull($block);
        $this->assertNull($block->store_id);
        $this->assertEquals('Global fallback', $block->content);
    }

    public function test_render_content_replaces_block_placeholders(): void
    {
        Block::create([
            'title' => 'Footer',
            'identifier' => 'footer',
            'status' => Block::STATUS_ENABLED,
            'content' => '<div class="footer">Footer content</div>',
        ]);

        $service = $this->createService();
        $html = $service->renderContent('Before {{block:footer}} After');

        $this->assertStringContainsString('<div class="footer">Footer content</div>', $html);
        $this->assertStringContainsString('Before', $html);
        $this->assertStringContainsString('After', $html);
    }

    public function test_render_content_replaces_empty_string_for_missing_block(): void
    {
        $service = $this->createService();
        $html = $service->renderContent('Before {{block:nonexistent}} After');

        $this->assertEquals('Before  After', $html);
    }

    public function test_render_content_handles_multiple_blocks(): void
    {
        Block::create([
            'title' => 'Block A',
            'identifier' => 'block-a',
            'status' => Block::STATUS_ENABLED,
            'content' => 'A',
        ]);
        Block::create([
            'title' => 'Block B',
            'identifier' => 'block-b',
            'status' => Block::STATUS_ENABLED,
            'content' => 'B',
        ]);

        $service = $this->createService();
        $html = $service->renderContent('{{block:block-a}} {{block:block-b}}');

        $this->assertStringContainsString('A', $html);
        $this->assertStringContainsString('B', $html);
    }
}
