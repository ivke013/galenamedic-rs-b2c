<?php

namespace Modules\Store\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Store\App\Models\Store;
use Modules\Store\App\Services\StoreService;
use Modules\Store\Database\Seeders\StorePermissionsSeeder;
use Tests\TestCase;

class StoreServiceTest extends TestCase
{
    use RefreshDatabase;

    private StoreService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StorePermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->service = $this->app->make(StoreService::class);
    }

    public function test_create_stores_store_with_required_fields(): void
    {
        $data = [
            'name' => 'Test Store',
            'domain' => 'test.local',
            'code' => 'TEST',
            'is_active' => true,
            'is_default' => false,
        ];

        $store = $this->service->create($data);

        $this->assertInstanceOf(Store::class, $store);
        $this->assertDatabaseHas('stores', ['name' => 'Test Store', 'domain' => 'test.local']);
        $this->assertSame('test.local', $store->domain);
    }

    public function test_create_auto_generates_code_when_empty(): void
    {
        $store = $this->service->create([
            'name' => 'My Store',
            'domain' => 'mystore.local',
            'is_active' => true,
        ]);

        $this->assertNotNull($store->code);
        $this->assertNotEmpty($store->code);
    }

    public function test_create_sets_other_stores_non_default_when_is_default_true(): void
    {
        Store::create(['name' => 'First', 'domain' => 'first.local', 'code' => 'F', 'is_active' => true, 'is_default' => true]);
        Store::create(['name' => 'Second', 'domain' => 'second.local', 'code' => 'S', 'is_active' => true, 'is_default' => false]);

        $this->service->create([
            'name' => 'Third',
            'domain' => 'third.local',
            'code' => 'THIRD',
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->assertTrue(Store::where('domain', 'third.local')->first()->is_default);
        $this->assertFalse(Store::where('domain', 'first.local')->first()->is_default);
        $this->assertFalse(Store::where('domain', 'second.local')->first()->is_default);
    }

    public function test_update_modifies_store(): void
    {
        $store = Store::create([
            'name' => 'Original',
            'domain' => 'original.local',
            'code' => 'ORIG',
            'is_active' => true,
        ]);

        $updated = $this->service->update($store, [
            'name' => 'Updated Name',
            'domain' => 'updated.local',
            'is_active' => false,
        ]);

        $this->assertSame('Updated Name', $updated->name);
        $this->assertSame('updated.local', $updated->domain);
        $this->assertFalse($updated->is_active);
    }

    public function test_delete_removes_store(): void
    {
        $store = Store::create([
            'name' => 'To Delete',
            'domain' => 'delete.local',
            'code' => 'DEL',
            'is_active' => true,
        ]);

        $result = $this->service->delete($store);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('stores', ['domain' => 'delete.local']);
    }

    public function test_paginate_returns_filtered_results(): void
    {
        Store::create(['name' => 'Alpha', 'domain' => 'alpha.local', 'code' => 'A', 'is_active' => true]);
        Store::create(['name' => 'Beta', 'domain' => 'beta.local', 'code' => 'B', 'is_active' => true]);
        Store::create(['name' => 'Gamma', 'domain' => 'gamma.local', 'code' => 'G', 'is_active' => false]);

        $result = $this->service->paginate(10, ['is_active' => true]);

        $this->assertCount(2, $result->items());
    }

    public function test_paginate_search_filters_by_name_domain_code_email(): void
    {
        Store::create(['name' => 'Shop One', 'domain' => 'shop1.local', 'code' => 'S1', 'email' => 'one@test.com', 'is_active' => true]);

        $result = $this->service->paginate(10, ['search' => 'Shop']);
        $this->assertCount(1, $result->items());

        $result = $this->service->paginate(10, ['search' => 'shop1']);
        $this->assertCount(1, $result->items());

        $result = $this->service->paginate(10, ['search' => 'nonexistent']);
        $this->assertCount(0, $result->items());
    }

    public function test_get_all_active_returns_only_active_stores(): void
    {
        Store::create(['name' => 'A', 'domain' => 'a.local', 'code' => 'A', 'is_active' => true]);
        Store::create(['name' => 'B', 'domain' => 'b.local', 'code' => 'B', 'is_active' => false]);

        $stores = $this->service->getAllActive();

        $this->assertCount(1, $stores);
        $this->assertSame('A', $stores->first()->name);
    }

    public function test_invalidates_cache_on_create(): void
    {
        Cache::put('store:domain:new.local', 1, 3600);

        $this->service->create([
            'name' => 'New',
            'domain' => 'new.local',
            'code' => 'NEW',
            'is_active' => true,
        ]);

        $this->assertNull(Cache::get('store:domain:new.local'));
    }

    public function test_create_syncs_currency_symbol_from_core(): void
    {
        $store = $this->service->create([
            'name' => 'Test',
            'domain' => 'test.local',
            'code' => 'T',
            'currency' => 'RSD',
            'is_active' => true,
        ]);

        $this->assertSame('дин', $store->currency_symbol);
    }

    public function test_update_syncs_currency_symbol_when_currency_changes(): void
    {
        $store = Store::create([
            'name' => 'Original',
            'domain' => 'original.local',
            'code' => 'O',
            'currency' => 'RSD',
            'currency_symbol' => 'din',
            'is_active' => true,
        ]);

        $updated = $this->service->update($store, [
            'name' => 'Original',
            'domain' => 'original.local',
            'currency' => 'EUR',
            'is_active' => true,
        ]);

        $this->assertSame('€', $updated->currency_symbol);
    }

    public function test_invalidates_cache_on_update_domain_change(): void
    {
        $store = Store::create(['name' => 'X', 'domain' => 'old.local', 'code' => 'X', 'is_active' => true]);
        Cache::put('store:domain:old.local', $store->id, 3600);
        Cache::put('store:domain:new.local', null, 3600);

        $this->service->update($store, [
            'name' => 'X',
            'domain' => 'new.local',
            'is_active' => true,
        ]);

        $this->assertNull(Cache::get('store:domain:old.local'));
        $this->assertNull(Cache::get('store:domain:new.local'));
    }
}
