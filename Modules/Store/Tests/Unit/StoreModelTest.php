<?php

namespace Modules\Store\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StorePermissionsSeeder;
use Tests\TestCase;

class StoreModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StorePermissionsSeeder::class);
    }

    public function test_scope_active_filters_active_stores(): void
    {
        Store::create(['name' => 'A', 'domain' => 'a.local', 'code' => 'A', 'is_active' => true]);
        Store::create(['name' => 'B', 'domain' => 'b.local', 'code' => 'B', 'is_active' => false]);

        $active = Store::active()->get();

        $this->assertCount(1, $active);
        $this->assertTrue($active->first()->is_active);
    }

    public function test_scope_default_filters_default_store(): void
    {
        Store::create(['name' => 'A', 'domain' => 'a.local', 'code' => 'A', 'is_active' => true, 'is_default' => false]);
        Store::create(['name' => 'B', 'domain' => 'b.local', 'code' => 'B', 'is_active' => true, 'is_default' => true]);

        $default = Store::default()->first();

        $this->assertNotNull($default);
        $this->assertTrue($default->is_default);
    }

    public function test_fillable_attributes(): void
    {
        $store = new Store;
        $expected = ['name', 'domain', 'code', 'email', 'phone', 'address', 'city', 'zip_code', 'country', 'currency', 'currency_symbol', 'timezone', 'locale', 'is_active', 'is_default'];

        $this->assertEquals($expected, $store->getFillable());
    }

    public function test_casts_is_active_as_boolean(): void
    {
        $store = Store::create([
            'name' => 'Test',
            'domain' => 'test.local',
            'code' => 'T',
            'is_active' => 1,
        ]);

        $this->assertIsBool($store->is_active);
        $this->assertTrue($store->is_active);
    }

    public function test_casts_is_default_as_boolean(): void
    {
        $store = Store::create([
            'name' => 'Test',
            'domain' => 'test.local',
            'code' => 'T',
            'is_active' => true,
            'is_default' => 1,
        ]);

        $this->assertIsBool($store->is_default);
        $this->assertTrue($store->is_default);
    }
}
