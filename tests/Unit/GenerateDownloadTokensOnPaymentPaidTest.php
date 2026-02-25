<?php

namespace Tests\Unit;

use App\Events\Payments\PaymentPaid;
use App\Listeners\GenerateDownloadTokensOnPaymentPaid;
use App\Models\OrderDownload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductDownloadableLink;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Payments\App\Models\Payment;
use Tests\TestCase;

class GenerateDownloadTokensOnPaymentPaidTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
    }

    public function test_generates_tokens_for_downloadable_order_items(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('orders')) {
            $this->markTestSkipped('Orders table not present');
        }

        $product = Product::create([
            'sku' => 'DL-ORDER',
            'name' => 'E-book',
            'type' => Product::TYPE_DOWNLOADABLE,
            'price' => 1000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
            'download_limit' => 3,
            'download_expires_in_days' => 14,
            'download_requires_login' => true,
        ]);
        $link = ProductDownloadableLink::create([
            'product_id' => $product->id,
            'link_type' => 'url',
            'label' => 'PDF',
            'file_path' => 'https://example.com/book.pdf',
            'position' => 0,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-' . uniqid(),
            'status' => Order::STATUS_PENDING,
            'customer' => ['id' => 1, 'email' => 'test@test.com', 'name' => 'Test'],
            'billing_address' => [],
            'shipping_address' => null,
            'subtotal' => 1000,
            'total_vat' => 200,
            'total' => 1200,
            'shipping_cost' => 0,
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'shipping_method' => null,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 1,
            'price' => 1000,
            'vat_rate' => 20,
            'vat_amount' => 200,
            'total' => 1000,
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'gateway' => 'cod',
            'status' => Payment::STATUS_PAID,
            'amount' => 1200,
        ]);

        $listener = new GenerateDownloadTokensOnPaymentPaid();
        $listener->handle(new PaymentPaid($payment->id, $order->id));

        $downloads = OrderDownload::where('order_id', $order->id)->get();
        $this->assertCount(1, $downloads);
        $this->assertSame(1, $downloads->first()->user_id);
        $this->assertSame(3, $downloads->first()->max_downloads);
        $this->assertNotNull($downloads->first()->expires_at);
        $this->assertSame($link->id, $downloads->first()->product_downloadable_link_id);
    }
}
