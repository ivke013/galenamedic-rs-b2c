<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class StorefrontApiTest extends TestCase
{
    use RefreshDatabase;

    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = Store::create([
            'name' => 'Default',
            'domain' => 'localhost',
            'code' => 'DEFAULT',
            'is_active' => true,
            'is_default' => true,
            'locale' => 'en',
            'timezone' => 'UTC',
            'currency' => 'RSD',
            'currency_symbol' => 'din.',
        ]);
    }

    public function test_store_endpoint_returns_current_store(): void
    {
        $response = $this->getJson('http://localhost/api/storefront/v1/store');

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => ['id', 'name', 'code', 'domain', 'currency', 'locale'],
        ]);
        $response->assertJsonPath('data.id', $this->store->id);
    }

    public function test_store_resolver_uses_x_store_id_header(): void
    {
        $store2 = Store::create([
            'name' => 'Second',
            'domain' => 'second.local',
            'code' => 'S2',
            'is_active' => true,
            'locale' => 'sr',
            'timezone' => 'Europe/Belgrade',
            'currency' => 'RSD',
        ]);

        $response = $this->getJson('http://localhost/api/storefront/v1/store', [
            'X-Store-Id' => (string) $store2->id,
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.id', $store2->id);
        $response->assertJsonPath('data.locale', 'sr');
    }

    public function test_home_endpoint_returns_data(): void
    {
        $response = $this->getJson('/api/storefront/v1/home');

        $response->assertOk();
        $response->assertJsonStructure([
            'featured_products',
            'latest_products',
            'featured_categories',
            'brands',
        ]);
    }

    public function test_categories_index_returns_list(): void
    {
        $response = $this->getJson('/api/storefront/v1/categories');

        $response->assertOk();
        $response->assertJsonStructure(['categories']);
    }

    public function test_products_search_returns_empty_when_no_query(): void
    {
        $response = $this->getJson('/api/storefront/v1/products/search?q=');

        $response->assertOk();
        $response->assertJsonPath('total', 0);
    }

    public function test_cart_index_returns_empty_cart(): void
    {
        $response = $this->getJson('/api/storefront/v1/cart');

        $response->assertOk();
        $data = $response->json('data') ?? $response->json();
        $items = $data['items'] ?? $data['data']['items'] ?? [];
        $itemCount = $data['item_count'] ?? $data['data']['item_count'] ?? null;
        $this->assertEmpty($items);
        $this->assertSame(0, $itemCount);
        $this->assertNotEmpty($response->headers->get('X-Cart-Token'));
    }

    public function test_cart_add_item(): void
    {
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'price' => 100,
            'type' => 'simple',
            'enabled' => true,
        ]);
        $product->stores()->attach($this->store->id);

        $response = $this->postJson('/api/storefront/v1/cart', [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 100,
        ]);

        $response->assertStatus(201);
        $data = $response->json('data') ?? $response->json();
        $items = $data['items'] ?? [];
        $this->assertCount(1, $items);
        $this->assertSame($product->id, $items[0]['product_id']);
        $this->assertSame(2, $items[0]['quantity']);
        $this->assertSame(2, $data['item_count'] ?? 0);

        $token = $response->headers->get('X-Cart-Token');
        $this->assertNotEmpty($token);

        // Same token returns cart with item
        $getResponse = $this->getJson('/api/storefront/v1/cart', [
            'X-Cart-Token' => $token,
        ]);
        $getResponse->assertOk();
        $getData = $getResponse->json('data') ?? $getResponse->json();
        $this->assertSame(2, $getData['item_count'] ?? 0);
    }

    public function test_login_returns_token(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/storefront/v1/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['token', 'token_type', 'user']);
        $response->assertJsonPath('token_type', 'Bearer');
        $response->assertJsonPath('user.email', $user->email);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/storefront/v1/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422);
    }

    public function test_register_creates_user_and_returns_token(): void
    {
        $response = $this->postJson('/api/storefront/v1/register', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => true,
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['token', 'user']);
        $response->assertJsonPath('user.email', 'john@example.com');

        $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
        $this->assertDatabaseHas('customers', ['email' => 'john@example.com']);
    }

    public function test_user_endpoint_requires_auth(): void
    {
        $response = $this->getJson('/api/storefront/v1/user');

        $response->assertStatus(401);
    }

    public function test_logout_requires_auth(): void
    {
        $response = $this->postJson('/api/storefront/v1/logout');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_get_profile(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->getJson('/api/storefront/v1/user', [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertOk();
        $data = $response->json('data') ?? $response->json();
        $userData = $data['user'] ?? $data;
        $this->assertSame($user->email, $userData['email'] ?? null);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->postJson('/api/storefront/v1/logout', [], [
            'Authorization' => 'Bearer '.$token,
        ]);

        $response->assertOk();
    }
}
