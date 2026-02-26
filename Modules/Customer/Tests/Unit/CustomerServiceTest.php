<?php

namespace Modules\Customer\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Customer\App\Models\Customer;
use Modules\Customer\App\Models\CustomerGroup;
use Modules\Customer\App\Services\CustomerService;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class CustomerServiceTest extends TestCase
{
    use RefreshDatabase;

    private CustomerService $service;

    private Store $store;

    private CustomerGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(CustomerService::class);

        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Customer\Database\Seeders\CustomerGroupSeeder::class);

        $this->store = Store::create([
            'name' => 'Service Store',
            'domain' => 'service.local',
            'code' => 'SVC',
            'is_active' => true,
        ]);

        $this->group = CustomerGroup::where('code', 'general')->first();
    }

    public function test_create_creates_customer(): void
    {
        $data = [
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'create@service.com',
            'first_name' => ['en' => 'Create'],
            'last_name' => ['en' => 'Test'],
            'status' => 'active',
        ];

        $customer = $this->service->create($data);

        $this->assertInstanceOf(Customer::class, $customer);
        $this->assertDatabaseHas('customers', ['email' => 'create@service.com']);
    }

    public function test_update_modifies_customer(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'original@service.com',
            'first_name' => ['en' => 'Original'],
            'last_name' => ['en' => 'Name'],
            'status' => 'active',
        ]);

        $updated = $this->service->update($customer, [
            'email' => 'updated@service.com',
            'first_name' => ['en' => 'Updated'],
            'last_name' => ['en' => 'Name'],
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'status' => 'active',
        ]);

        $this->assertSame('updated@service.com', $updated->email);
        $this->assertDatabaseHas('customers', ['email' => 'updated@service.com']);
    }

    public function test_delete_removes_customer(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'delete@service.com',
            'first_name' => ['en' => 'Del'],
            'last_name' => ['en' => 'Me'],
            'status' => 'active',
        ]);

        $result = $this->service->delete($customer);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('customers', ['email' => 'delete@service.com']);
    }

    public function test_find_by_email_returns_customer(): void
    {
        Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'find@service.com',
            'first_name' => ['en' => 'Find'],
            'last_name' => ['en' => 'Me'],
            'status' => 'active',
        ]);

        $found = $this->service->findByEmail('find@service.com');

        $this->assertInstanceOf(Customer::class, $found);
        $this->assertSame('find@service.com', $found->email);
    }

    public function test_find_by_email_returns_null_when_not_found(): void
    {
        $found = $this->service->findByEmail('nonexistent@service.com');

        $this->assertNull($found);
    }

    public function test_find_by_user_id_returns_customer(): void
    {
        $user = User::factory()->create();
        Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'user_id' => $user->id,
            'email' => 'user@service.com',
            'first_name' => ['en' => 'User'],
            'last_name' => ['en' => 'Linked'],
            'status' => 'active',
        ]);

        $found = $this->service->findByUserId($user->id);

        $this->assertInstanceOf(Customer::class, $found);
        $this->assertSame($user->id, $found->user_id);
    }

    public function test_find_or_create_from_user_creates_when_missing(): void
    {
        $user = User::factory()->create();

        $customer = $this->service->findOrCreateFromUser($user);

        $this->assertInstanceOf(Customer::class, $customer);
        $this->assertSame($user->id, $customer->user_id);
        $this->assertSame($user->email, $customer->email);
    }

    public function test_find_or_create_from_user_returns_existing(): void
    {
        $user = User::factory()->create();
        $existing = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'user_id' => $user->id,
            'email' => $user->email,
            'first_name' => ['en' => 'Existing'],
            'last_name' => ['en' => 'Customer'],
            'status' => 'active',
        ]);

        $customer = $this->service->findOrCreateFromUser($user);

        $this->assertSame($existing->id, $customer->id);
    }
}
