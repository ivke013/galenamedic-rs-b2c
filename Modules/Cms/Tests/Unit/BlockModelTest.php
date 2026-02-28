<?php

namespace Modules\Cms\Tests\Unit;

use Modules\Cms\App\Models\Block;
use Modules\Cms\Tests\TestCase;
use Modules\Store\App\Models\Store;

class BlockModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
    }

    public function test_block_can_be_created(): void
    {
        $block = Block::create([
            'title' => 'Test Block',
            'identifier' => 'test-block',
            'status' => Block::STATUS_ENABLED,
            'content' => '<p>Hello</p>',
        ]);

        $this->assertDatabaseHas('cms_blocks', ['identifier' => 'test-block', 'title' => 'Test Block']);
        $this->assertEquals(Block::STATUS_ENABLED, $block->status);
    }

    public function test_block_with_store(): void
    {
        $store = Store::create([
            'name' => 'Test Store',
            'domain' => 'test.local',
            'code' => 'TST',
            'is_active' => true,
        ]);

        $block = Block::create([
            'store_id' => $store->id,
            'title' => 'Store Block',
            'identifier' => 'store-block',
            'status' => Block::STATUS_ENABLED,
            'content' => 'Store content',
        ]);

        $this->assertNotNull($block->store);
        $this->assertEquals($store->id, $block->store_id);
    }

    public function test_block_has_store_relation(): void
    {
        $store = Store::create([
            'name' => 'Relation Store',
            'domain' => 'relation.local',
            'code' => 'REL',
            'is_active' => true,
        ]);

        $block = Block::create([
            'store_id' => $store->id,
            'title' => 'Relation Block',
            'identifier' => 'relation-block',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
        ]);

        $this->assertNotNull($block->store);
        $this->assertEquals('Relation Store', $block->store->name);
    }

    public function test_block_fillable_attributes(): void
    {
        $block = new Block;
        $expected = ['store_id', 'title', 'identifier', 'status', 'content'];
        $this->assertEquals($expected, $block->getFillable());
    }

    public function test_block_uses_soft_deletes(): void
    {
        $block = Block::create([
            'title' => 'Soft Delete Block',
            'identifier' => 'soft-delete-block',
            'status' => Block::STATUS_ENABLED,
            'content' => null,
        ]);

        $block->delete();
        $this->assertSoftDeleted('cms_blocks', ['id' => $block->id]);
    }

    public function test_block_status_constants(): void
    {
        $this->assertEquals('enabled', Block::STATUS_ENABLED);
        $this->assertEquals('disabled', Block::STATUS_DISABLED);
    }
}
