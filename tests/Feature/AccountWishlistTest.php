<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Customer\App\Models\Customer;
use Modules\Customer\App\Models\WishlistItem;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class AccountWishlistTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Customer $customer;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $store = Store::first();
        $this->user = User::factory()->create(['email_verified_at' => now()]);
        $this->customer = Customer::create([
            'user_id' => $this->user->id,
            'email' => $this->user->email,
            'first_name' => ['en' => 'Test'],
            'last_name' => ['en' => 'User'],
            'status' => 'active',
        ]);
        $this->product = Product::create([
            'sku' => 'WLTEST-'.uniqid(),
            'name' => 'Wishlist Test Product',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        if ($store) {
            $this->product->stores()->attach($store->id);
        }
    }

    public function test_wishlist_index_requires_auth(): void
    {
        $response = $this->get(route('account.wishlist.index'));
        $response->assertRedirect();
    }

    public function test_wishlist_index_returns_200_with_empty_list(): void
    {
        $response = $this->actingAs($this->user)->get(route('account.wishlist.index'));
        $response->assertOk();
        $response->assertSee(__('storefront::storefront.wishlist'), false);
    }

    public function test_can_add_product_to_wishlist(): void
    {
        $response = $this->actingAs($this->user)->post(route('account.wishlist.store'), [
            'product_id' => $this->product->id,
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('customer_wishlist', [
            'customer_id' => $this->customer->id,
            'product_id' => $this->product->id,
        ]);
    }

    public function test_adding_same_product_twice_keeps_single_item(): void
    {
        $this->actingAs($this->user)->post(route('account.wishlist.store'), [
            'product_id' => $this->product->id,
        ]);
        $this->actingAs($this->user)->post(route('account.wishlist.store'), [
            'product_id' => $this->product->id,
        ]);

        $count = WishlistItem::where('customer_id', $this->customer->id)
            ->where('product_id', $this->product->id)
            ->count();
        $this->assertSame(1, $count);
    }

    public function test_can_remove_product_from_wishlist(): void
    {
        WishlistItem::create([
            'customer_id' => $this->customer->id,
            'product_id' => $this->product->id,
        ]);

        $response = $this->actingAs($this->user)->delete(route('account.wishlist.destroy', $this->product->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('customer_wishlist', [
            'customer_id' => $this->customer->id,
            'product_id' => $this->product->id,
        ]);
    }

    public function test_wishlist_store_validates_product_id(): void
    {
        $response = $this->actingAs($this->user)->post(route('account.wishlist.store'), [
            'product_id' => 99999,
        ]);
        $response->assertSessionHasErrors('product_id');
    }
}
