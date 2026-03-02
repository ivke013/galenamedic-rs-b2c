<?php

namespace Modules\Inventory\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class WarehouseCrudTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--database' => 'testing']);

        Permission::firstOrCreate(['name' => 'inventory.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'inventory.manage', 'guard_name' => 'web']);

        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions(['inventory.view', 'inventory.manage']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    public function test_warehouse_index_returns_200(): void
    {
        $store = Store::firstOrCreate(
            ['code' => 'TST'],
            ['name' => 'Test Store', 'domain' => 'test.local', 'is_active' => true]
        );

        $response = $this->actingAs($this->admin)->get(route('inventory.admin.warehouses.index'));
        $response->assertOk();
    }

    public function test_warehouse_create_and_store(): void
    {
        $store = Store::firstOrCreate(
            ['code' => 'TST'],
            ['name' => 'Test Store', 'domain' => 'test.local', 'is_active' => true]
        );

        $response = $this->actingAs($this->admin)->post(route('inventory.admin.warehouses.store'), [
            'store_id' => $store->id,
            'code' => 'WH1',
            'name' => 'Main Warehouse',
            'address' => '123 Main St',
            'is_active' => '1',
            'default_for_store' => '0',
        ]);

        $response->assertRedirect(route('inventory.admin.warehouses.index'));

        $warehouse = Warehouse::where('code', 'WH1')->first();
        $this->assertNotNull($warehouse);
        $this->assertEquals('Main Warehouse', $warehouse->name);
    }
}
