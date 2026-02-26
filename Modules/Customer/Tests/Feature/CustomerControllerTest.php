<?php

namespace Modules\Customer\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Customer\App\Models\Customer;
use Modules\Customer\App\Models\CustomerGroup;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class CustomerControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $userViewOnly;

    private Store $store;

    private CustomerGroup $group;

    protected function setUp(): void
    {
        parent::setUp();
        Theme::set('admin-default');

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Customer\Database\Seeders\CustomerGroupSeeder::class);

        $this->store = Store::create([
            'name' => 'Test Store',
            'domain' => 'test.local',
            'code' => 'TEST',
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->group = CustomerGroup::where('code', 'general')->first();

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');

        $this->userViewOnly = User::factory()->create();
        $this->userViewOnly->givePermissionTo('customers.view');
    }

    public function test_index_requires_auth(): void
    {
        $response = $this->get(route('customers.admin.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_index_requires_customers_view_permission(): void
    {
        $userNoPerm = User::factory()->create();

        $response = $this->actingAs($userNoPerm)->get(route('customers.admin.index'));

        $response->assertForbidden();
    }

    public function test_index_shows_customers_list(): void
    {
        Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'cust@example.com',
            'first_name' => ['en' => 'John'],
            'last_name' => ['en' => 'Doe'],
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->userViewOnly)->get(route('customers.admin.index'));

        $response->assertOk();
        $response->assertSee('cust@example.com');
        $response->assertSee('John Doe', false);
    }

    public function test_index_shows_add_customer_button_for_manage_permission(): void
    {
        $response = $this->actingAs($this->admin)->get(route('customers.admin.index'));

        $response->assertOk();
        $response->assertSee(route('customers.admin.create'));
    }

    public function test_index_pagination(): void
    {
        $response = $this->actingAs($this->userViewOnly)->get(route('customers.admin.index'));

        $response->assertOk();
        $response->assertSee(__('catalog::catalog.records_found'), false);
    }

    public function test_index_filters_by_email(): void
    {
        Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'findme@example.com',
            'first_name' => ['en' => 'Find'],
            'last_name' => ['en' => 'Me'],
            'status' => 'active',
        ]);
        Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'other@example.com',
            'first_name' => ['en' => 'Other'],
            'last_name' => ['en' => 'User'],
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->userViewOnly)->get(route('customers.admin.index', ['email' => 'findme']));

        $response->assertOk();
        $response->assertSee('findme@example.com');
        $response->assertDontSee('other@example.com');
    }

    public function test_index_filters_by_customer_group(): void
    {
        $vip = CustomerGroup::where('code', 'vip')->first();
        Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $vip->id,
            'email' => 'vip@example.com',
            'first_name' => ['en' => 'Vip'],
            'last_name' => ['en' => 'Customer'],
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->userViewOnly)->get(route('customers.admin.index', ['customer_group_id' => $vip->id]));

        $response->assertOk();
        $response->assertSee('vip@example.com');
    }

    public function test_create_form_requires_customers_manage_permission(): void
    {
        $response = $this->actingAs($this->userViewOnly)->get(route('customers.admin.create'));

        $response->assertForbidden();
    }

    public function test_create_form_shows_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->get(route('customers.admin.create'));

        $response->assertOk();
        $response->assertSee('store_id');
        $response->assertSee('email');
        $response->assertSee('first_name');
        $response->assertSee('last_name');
        $response->assertSee('customer_group_id');
        $response->assertSee('select2');
    }

    public function test_store_creates_customer(): void
    {
        $response = $this->actingAs($this->admin)->post(route('customers.admin.store'), [
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'newcust@example.com',
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'phone' => '+381601234567',
            'status' => 'active',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('customers', ['email' => 'newcust@example.com']);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('customers.admin.store'), []);

        $response->assertSessionHasErrors(['store_id', 'customer_group_id', 'email', 'first_name', 'last_name']);
    }

    public function test_store_validates_email_format(): void
    {
        $response = $this->actingAs($this->admin)->post(route('customers.admin.store'), [
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'invalid-email',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_show_displays_customer(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'show@example.com',
            'first_name' => ['en' => 'Show'],
            'last_name' => ['en' => 'Me'],
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->userViewOnly)->get(route('customers.admin.show', $customer));

        $response->assertOk();
        $response->assertSee('show@example.com');
    }

    public function test_edit_form_requires_manage_permission(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'edit@example.com',
            'first_name' => ['en' => 'Edit'],
            'last_name' => ['en' => 'Me'],
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->userViewOnly)->get(route('customers.admin.edit', $customer));

        $response->assertForbidden();
    }

    public function test_update_modifies_customer(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'update@example.com',
            'first_name' => ['en' => 'Before'],
            'last_name' => ['en' => 'Name'],
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->put(route('customers.admin.update', $customer), [
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'updated@example.com',
            'first_name' => 'After',
            'last_name' => 'Updated',
            'status' => 'active',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('customers', ['email' => 'updated@example.com']);
    }

    public function test_update_validates_required_fields(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'valid@example.com',
            'first_name' => ['en' => 'Valid'],
            'last_name' => ['en' => 'User'],
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->put(route('customers.admin.update', $customer), [
            'store_id' => '',
            'customer_group_id' => '',
            'email' => '',
            'first_name' => '',
            'last_name' => '',
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors(['store_id', 'customer_group_id', 'email', 'first_name', 'last_name']);
    }

    public function test_destroy_deletes_customer(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'delete@example.com',
            'first_name' => ['en' => 'Delete'],
            'last_name' => ['en' => 'Me'],
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('customers.admin.destroy', $customer));

        $response->assertRedirect(route('customers.admin.index'));
        $this->assertDatabaseMissing('customers', ['email' => 'delete@example.com']);
    }

    public function test_destroy_requires_manage_permission(): void
    {
        $customer = Customer::create([
            'store_id' => $this->store->id,
            'customer_group_id' => $this->group->id,
            'email' => 'nodelete@example.com',
            'first_name' => ['en' => 'No'],
            'last_name' => ['en' => 'Delete'],
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->userViewOnly)->delete(route('customers.admin.destroy', $customer));

        $response->assertForbidden();
        $this->assertDatabaseHas('customers', ['email' => 'nodelete@example.com']);
    }

    public function test_advanced_filters_panel_visible(): void
    {
        $response = $this->actingAs($this->userViewOnly)->get(route('customers.admin.index'));

        $response->assertOk();
        $response->assertSee(__('customer::customer.advanced_filter'), false);
        $response->assertSee('id_from');
        $response->assertSee('country');
        $response->assertSee('customer_group_id');
    }
}
