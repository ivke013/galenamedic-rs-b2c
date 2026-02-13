<?php

namespace Modules\Store\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Store\App\Http\Requests\StoreStoreRequest;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StorePermissionsSeeder;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StoreStoreRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StorePermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
    }

    private function createRequest(array $data, ?bool $withPermission = true): StoreStoreRequest
    {
        $user = User::factory()->create();
        if ($withPermission) {
            $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
            $adminRole->givePermissionTo('stores.create');
            $user->assignRole($adminRole);
        }

        $request = StoreStoreRequest::create('/admin/stores', 'POST', $data);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    public function test_authorize_denies_without_permission(): void
    {
        $request = $this->createRequest(['name' => 'Test', 'domain' => 'test.local'], false);
        $this->assertFalse($request->authorize());
    }

    public function test_authorize_allows_with_stores_create_permission(): void
    {
        $request = $this->createRequest(['name' => 'Test', 'domain' => 'test.local'], true);
        $this->assertTrue($request->authorize());
    }

    public function test_rules_require_name_and_domain(): void
    {
        $request = $this->createRequest([], true);
        $validator = $this->app['validator']->make([], $request->rules());
        $this->assertTrue($validator->fails());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('domain', $errors);
    }

    public function test_rules_validate_domain_unique(): void
    {
        Store::create(['name' => 'Existing', 'domain' => 'existing.local', 'code' => 'E', 'is_active' => true]);

        $request = $this->createRequest([
            'name' => 'New',
            'domain' => 'existing.local',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('domain', $validator->errors()->toArray());
    }

    public function test_rules_validate_domain_format(): void
    {
        $request = $this->createRequest([
            'name' => 'Test',
            'domain' => 'invalid domain!',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('domain', $validator->errors()->toArray());
    }

    public function test_rules_accept_valid_domain_localhost(): void
    {
        $request = $this->createRequest([
            'name' => 'Test',
            'domain' => 'localhost',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_rules_accept_valid_domain_with_dots(): void
    {
        $request = $this->createRequest([
            'name' => 'Test',
            'domain' => 'shop.example.com',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_rules_validate_email_format_when_provided(): void
    {
        $request = $this->createRequest([
            'name' => 'Test',
            'domain' => 'test.local',
            'email' => 'not-an-email',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
    }

    public function test_rules_reject_currency_not_in_core(): void
    {
        $request = $this->createRequest([
            'name' => 'Test',
            'domain' => 'test.local',
            'currency' => 'XXX',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('currency', $validator->errors()->toArray());
    }

    public function test_rules_reject_country_not_in_core(): void
    {
        $request = $this->createRequest([
            'name' => 'Test',
            'domain' => 'test.local',
            'country' => 'XX',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('country', $validator->errors()->toArray());
    }

    public function test_rules_reject_invalid_timezone(): void
    {
        $request = $this->createRequest([
            'name' => 'Test',
            'domain' => 'test.local',
            'timezone' => 'Invalid/Timezone',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('timezone', $validator->errors()->toArray());
    }

    public function test_rules_accept_valid_country_currency_timezone(): void
    {
        $request = $this->createRequest([
            'name' => 'Test',
            'domain' => 'test.local',
            'country' => 'RS',
            'currency' => 'RSD',
            'timezone' => 'Europe/Belgrade',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_rules_accept_full_valid_data(): void
    {
        $request = $this->createRequest([
            'name' => 'Test Store',
            'domain' => 'test.local',
            'code' => 'TEST',
            'email' => 'store@example.com',
            'phone' => '+381111234567',
            'address' => 'Street 1',
            'city' => 'Belgrade',
            'zip_code' => '11000',
            'country' => 'RS',
            'currency' => 'RSD',
            'currency_symbol' => 'дин',
            'timezone' => 'Europe/Belgrade',
            'locale' => 'sr',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }
}
