<?php

namespace Modules\Reviews\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Reviews\App\Models\ProductReview;
use Modules\Reviews\App\Models\ProductReviewAggregate;
use Modules\Reviews\App\Services\ReviewService;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class ReviewSubmitAndModerationTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $this->store = Store::create([
            'name' => 'Shop Test',
            'domain' => 'shop.local',
            'code' => 'SHOP',
            'is_active' => true,
            'root_category_id' => Category::where('is_default', true)->first()->id,
        ]);

        $this->product = Product::create([
            'sku' => 'REV-PROD-1',
            'name' => 'Review Test Product',
            'type' => 'simple',
            'price' => 1000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $this->product->stores()->attach($this->store->id);
        $this->product->categories()->sync(Category::limit(1)->pluck('id')->toArray());
    }

    public function test_guest_submit_review_creates_pending_review(): void
    {
        $response = $this->post('http://shop.local/product-reviews', [
            '_token' => csrf_token(),
            'product_id' => $this->product->id,
            'store_id' => $this->store->id,
            'rating' => 5,
            'title' => 'Great product',
            'body' => 'This is a minimum length review body here.',
            'guest_name' => 'Guest User',
            'guest_email' => 'guest@example.com',
            'website_url' => '',
        ], ['Referer' => 'http://shop.local/product/' . $this->product->id]);

        $response->assertRedirect();
        $this->assertDatabaseHas('product_reviews', [
            'store_id' => $this->store->id,
            'product_id' => $this->product->id,
            'rating' => 5,
            'status' => ProductReview::STATUS_PENDING,
            'guest_name' => 'Guest User',
            'guest_email' => 'guest@example.com',
        ]);
    }

    public function test_approve_review_updates_aggregate(): void
    {
        $review = ProductReview::create([
            'store_id' => $this->store->id,
            'product_id' => $this->product->id,
            'user_id' => null,
            'guest_name' => 'Tester',
            'guest_email' => 't@t.com',
            'rating' => 4,
            'body' => 'Good product.',
            'status' => ProductReview::STATUS_PENDING,
        ]);

        $user = User::factory()->create();
        $service = $this->app->make(ReviewService::class);
        $service->approveReview($review, $user->id);

        $aggregate = ProductReviewAggregate::where('store_id', $this->store->id)
            ->where('product_id', $this->product->id)
            ->first();

        $this->assertNotNull($aggregate);
        $this->assertSame(1, (int) $aggregate->reviews_count);
        $this->assertSame('4.00', (string) $aggregate->avg_rating);
        $this->assertSame(1, (int) $aggregate->rating_4_count);
    }

    public function test_store_scoping_review_from_other_store_not_in_list(): void
    {
        $store2 = Store::create([
            'name' => 'Shop Two',
            'domain' => 'shop2.local',
            'code' => 'SHOP2',
            'is_active' => true,
            'root_category_id' => Category::where('is_default', true)->first()->id,
        ]);
        $this->product->stores()->attach($store2->id);

        ProductReview::create([
            'store_id' => $this->store->id,
            'product_id' => $this->product->id,
            'rating' => 5,
            'body' => 'Only for store one.',
            'status' => ProductReview::STATUS_APPROVED,
        ]);

        $repo = $this->app->make(\Modules\Reviews\App\Repositories\ProductReviewRepository::class);
        $listStore2 = $repo->getApprovedForProduct($store2->id, $this->product->id, 10, 1, 'newest');
        $listStore1 = $repo->getApprovedForProduct($this->store->id, $this->product->id, 10, 1, 'newest');

        $this->assertSame(0, $listStore2->total());
        $this->assertSame(1, $listStore1->total());
    }

    public function test_rate_limit_returns_429_after_limit_exceeded(): void
    {
        $limit = (int) (explode(',', config('reviews.submit_rate_limit', '5,10'))[0] ?: 5);
        for ($i = 0; $i < $limit; $i++) {
            $this->post('http://shop.local/product-reviews', [
                '_token' => csrf_token(),
                'product_id' => $this->product->id,
                'store_id' => $this->store->id,
                'rating' => 5,
                'body' => 'Review body number ' . $i . ' with enough text.',
                'guest_name' => 'User ' . $i,
                'guest_email' => 'user' . $i . '@example.com',
                'website_url' => '',
            ], ['Referer' => 'http://shop.local/']);
        }

        $response = $this->post('http://shop.local/product-reviews', [
            '_token' => csrf_token(),
            'product_id' => $this->product->id,
            'store_id' => $this->store->id,
            'rating' => 5,
            'body' => 'One more review body with enough characters here.',
            'guest_name' => 'Extra',
            'guest_email' => 'extra@example.com',
            'website_url' => '',
        ], ['Referer' => 'http://shop.local/']);

        $response->assertStatus(429);
    }
}
