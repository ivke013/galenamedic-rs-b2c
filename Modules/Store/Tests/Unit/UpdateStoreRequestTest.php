<?php

namespace Modules\Store\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Modules\Store\App\Http\Requests\UpdateStoreRequest;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StorePermissionsSeeder;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UpdateStoreRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StorePermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
    }

    private function createRequest(Store $store, array $data, ?bool $withPermission = true): UpdateStoreRequest
    {
        $user = User::factory()->create();
        if ($withPermission) {
            $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
            $adminRole->givePermissionTo('stores.update');
            $user->assignRole($adminRole);
        }

        $request = UpdateStoreRequest::create(
            "/admin/stores/{$store->id}",
            'PUT',
            $data
        );
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);
        $request->setUserResolver(fn () => $user);
        $request->setRouteResolver(function () use ($store, $request) {
            $route = new Route(['PUT'], "/admin/stores/{$store->id}", []);
            $route->bind($request);
            $route->setParameter('store', $store);

            return $route;
        });

        return $request;
    }

    public function test_authorize_denies_without_permission(): void
    {
        $store = Store::create([
            'name' => 'Store',
            'domain' => 'store.local',
            'code' => 'S',
            'is_active' => true,
        ]);
        $request = $this->createRequest($store, ['name' => 'Updated', 'domain' => 'store.local'], false);
        $this->assertFalse($request->authorize());
    }

    public function test_authorize_allows_with_stores_update_permission(): void
    {
        $store = Store::create([
            'name' => 'Store',
            'domain' => 'store.local',
            'code' => 'S',
            'is_active' => true,
        ]);
        $request = $this->createRequest($store, ['name' => 'Updated', 'domain' => 'store.local'], true);
        $this->assertTrue($request->authorize());
    }

    public function test_rules_allow_same_domain_on_update(): void
    {
        $store = Store::create([
            'name' => 'Store',
            'domain' => 'store.local',
            'code' => 'S',
            'is_active' => true,
        ]);
        $request = $this->createRequest($store, [
            'name' => 'Updated Name',
            'domain' => 'store.local',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_rules_reject_other_store_domain_on_update(): void
    {
        Store::create([
            'name' => 'Other',
            'domain' => 'other.local',
            'code' => 'O',
            'is_active' => true,
        ]);
        $store = Store::create([
            'name' => 'Store',
            'domain' => 'store.local',
            'code' => 'S',
            'is_active' => true,
        ]);
        $request = $this->createRequest($store, [
            'name' => 'Updated',
            'domain' => 'other.local',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('domain', $validator->errors()->toArray());
    }

    public function test_rules_require_name_and_domain(): void
    {
        $store = Store::create([
            'name' => 'Store',
            'domain' => 'store.local',
            'code' => 'S',
            'is_active' => true,
        ]);
        $request = $this->createRequest($store, [], true);
        $validator = $this->app['validator']->make([], $request->rules());
        $this->assertTrue($validator->fails());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('domain', $errors);
    }

    public function test_rules_reject_invalid_country_on_update(): void
    {
        $store = Store::create([
            'name' => 'Store',
            'domain' => 'store.local',
            'code' => 'S',
            'is_active' => true,
        ]);
        $request = $this->createRequest($store, [
            'name' => 'Updated',
            'domain' => 'store.local',
            'country' => 'XX',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('country', $validator->errors()->toArray());
    }

    public function test_rules_reject_invalid_timezone_on_update(): void
    {
        $store = Store::create([
            'name' => 'Store',
            'domain' => 'store.local',
            'code' => 'S',
            'is_active' => true,
        ]);
        $request = $this->createRequest($store, [
            'name' => 'Updated',
            'domain' => 'store.local',
            'timezone' => 'Invalid/Zone',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('timezone', $validator->errors()->toArray());
    }
}
