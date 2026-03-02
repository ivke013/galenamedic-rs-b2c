<?php

namespace Modules\Inventory\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Inventory\App\Models\InventoryAdjustment;
use Modules\Inventory\App\Models\InventoryAdjustmentItem;
use Modules\Inventory\App\Models\InventoryStock;
use Modules\Inventory\App\Models\InventoryTransfer;
use Modules\Inventory\App\Models\InventoryTransferItem;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Inventory\App\Services\InventoryService;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--database' => 'testing']);
    }

    public function test_get_or_create_stock_creates_new(): void
    {
        $store = Store::firstOrCreate(
            ['code' => 'TST'],
            ['name' => 'Test Store', 'domain' => 'test.local', 'is_active' => true]
        );

        $warehouse = Warehouse::create([
            'store_id' => $store->id,
            'code' => 'WH1',
            'name' => 'Main',
            'is_active' => true,
        ]);

        $product = Product::create([
            'sku' => 'SKU-X',
            'type' => 'simple',
            'name' => 'Product X',
            'price' => 1000,
            'enabled' => true,
        ]);

        $service = app(InventoryService::class);
        $stock = $service->getOrCreateStock($warehouse->id, $product->id, null);

        $this->assertNotNull($stock->id);
        $this->assertEquals(0, $stock->on_hand);
        $this->assertEquals(0, $stock->reserved);
        $this->assertEquals('SKU-X', $stock->sku);
    }

    public function test_adjust_increases_on_hand(): void
    {
        $store = Store::firstOrCreate(
            ['code' => 'TST'],
            ['name' => 'Test Store', 'domain' => 'test.local', 'is_active' => true]
        );

        $warehouse = Warehouse::create([
            'store_id' => $store->id,
            'code' => 'WH1',
            'name' => 'Main',
            'is_active' => true,
        ]);

        $product = Product::create([
            'sku' => 'SKU-Y',
            'type' => 'simple',
            'name' => 'Product Y',
            'price' => 1000,
            'enabled' => true,
        ]);

        $stock = InventoryStock::create([
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'sku' => 'SKU-Y',
            'on_hand' => 10,
            'reserved' => 0,
            'incoming' => 0,
            'min_qty' => 0,
            'reorder_point' => 0,
        ]);

        $adjustment = InventoryAdjustment::create([
            'warehouse_id' => $warehouse->id,
            'status' => InventoryAdjustment::STATUS_DRAFT,
            'reason' => 'Stock count',
            'created_by' => null,
        ]);

        InventoryAdjustmentItem::create([
            'adjustment_id' => $adjustment->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'sku' => 'SKU-Y',
            'qty' => 5,
            'type' => InventoryAdjustmentItem::TYPE_ADD,
        ]);

        $service = app(InventoryService::class);
        $service->adjust($adjustment);

        $stock->refresh();
        $this->assertEquals(15, $stock->on_hand);

        $adjustment->refresh();
        $this->assertEquals(InventoryAdjustment::STATUS_APPLIED, $adjustment->status);
    }
}
