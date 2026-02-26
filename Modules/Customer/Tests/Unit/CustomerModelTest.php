<?php

namespace Modules\Customer\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Customer\App\Models\Customer;
use Modules\Customer\App\Models\CustomerGroup;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class CustomerModelTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private CustomerGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Customer\Database\Seeders\CustomerGroupSeeder::class);

        $this->store = Store::create([
            'name' => 'Test Store',
            'domain' => 'model-test.local',
            'code' => 'MT',
            'is_active' => true,
        ]);

        $this->group = CustomerGroup::where('code', 'general')->first();
    }

    public function test_get_full_name_returns_concatenated_names(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'fullname@test.com',
            'first_name' => ['en' => 'John', 'sr' => 'Jovan'],
            'last_name' => ['en' => 'Doe', 'sr' => 'Dojić'],
            'status' => 'active',
        ]);

        app()->setLocale('en');
        $this->assertSame('John Doe', $customer->getFullName());
        app()->setLocale('sr');
        $this->assertSame('Jovan Dojić', $customer->getFullName('sr'));
    }

    public function test_get_full_name_with_missing_locale_falls_back(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'fallback@test.com',
            'first_name' => ['en' => 'Only'],
            'last_name' => ['en' => 'English'],
            'status' => 'active',
        ]);

        app()->setLocale('de');
        $this->assertSame('Only English', $customer->getFullName());
    }

    public function test_is_guest_returns_true_when_no_user_id(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'guest@test.com',
            'first_name' => ['en' => 'Guest'],
            'last_name' => ['en' => 'User'],
            'status' => 'active',
        ]);

        $this->assertTrue($customer->isGuest());
        $this->assertFalse($customer->isRegistered());
    }

    public function test_is_registered_returns_true_when_user_id_set(): void
    {
        $user = User::factory()->create();
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'user_id' => $user->id,
            'email' => 'reg@test.com',
            'first_name' => ['en' => 'Reg'],
            'last_name' => ['en' => 'User'],
            'status' => 'active',
        ]);

        $this->assertFalse($customer->isGuest());
        $this->assertTrue($customer->isRegistered());
    }

    public function test_store_relationship(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'store@test.com',
            'first_name' => ['en' => 'S'],
            'last_name' => ['en' => 'T'],
            'status' => 'active',
        ]);

        $this->assertNotNull($customer->store);
        $this->assertSame($this->store->id, $customer->store->id);
    }

    public function test_customer_group_relationship(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'group@test.com',
            'first_name' => ['en' => 'G'],
            'last_name' => ['en' => 'R'],
            'status' => 'active',
        ]);

        $this->assertNotNull($customer->customerGroup);
        $this->assertSame('general', $customer->customerGroup->code);
    }

    public function test_billing_address_accessor(): void
    {
        $addr = ['street' => 'Main St', 'city' => 'Belgrade'];
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'billing@test.com',
            'first_name' => ['en' => 'B'],
            'last_name' => ['en' => 'A'],
            'billing_address' => $addr,
            'status' => 'active',
        ]);

        $this->assertSame($addr, $customer->getBillingAddress());
    }

    public function test_shipping_address_falls_back_to_billing(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'ship@test.com',
            'first_name' => ['en' => 'S'],
            'last_name' => ['en' => 'H'],
            'billing_address' => ['city' => 'Belgrade'],
            'status' => 'active',
        ]);

        $this->assertSame(['city' => 'Belgrade'], $customer->getShippingAddress());
    }
}
