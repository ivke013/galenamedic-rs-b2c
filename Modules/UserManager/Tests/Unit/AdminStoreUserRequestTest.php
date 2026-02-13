<?php

namespace Modules\UserManager\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Core\Database\Seeders\CountriesSeeder;
use Modules\UserManager\App\Http\Requests\AdminStoreUserRequest;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\Tests\UserManagerTestSetup;
use Tests\TestCase;

class AdminStoreUserRequestTest extends TestCase
{
    use RefreshDatabase, UserManagerTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CountriesSeeder::class);
        $this->seedRolesAndPermissions();
        $this->createTestUsers();
    }

    protected function createRequest(array $data, ?User $user = null): AdminStoreUserRequest
    {
        $request = AdminStoreUserRequest::create('/admin/users', 'POST', $data);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);
        $session = $this->app['session']->driver();
        $session->start();
        $request->setLaravelSession($session);
        if ($user) {
            $request->setUserResolver(fn () => $user);
        }
        return $request;
    }

    public function test_authorize_returns_false_when_guest(): void
    {
        $request = $this->createRequest(['name' => 'Test', 'email' => 'test@example.com'], null);
        $this->assertFalse($request->authorize());
    }

    public function test_authorize_returns_false_when_user_lacks_permission(): void
    {
        $request = $this->createRequest(['name' => 'Test', 'email' => 'test@example.com'], $this->user);
        $this->assertFalse($request->authorize());
    }

    public function test_authorize_returns_true_when_admin_has_users_create(): void
    {
        $request = $this->createRequest(['name' => 'Test', 'email' => 'test@example.com'], $this->admin);
        $this->assertTrue($request->authorize());
    }

    public function test_rules_require_name_and_email(): void
    {
        $request = $this->createRequest([], $this->admin);
        $validator = $this->app['validator']->make([], $request->rules());
        $this->assertTrue($validator->fails());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('first_name', $errors);
        $this->assertArrayHasKey('last_name', $errors);
        $this->assertArrayHasKey('role', $errors);
        $this->assertArrayHasKey('status', $errors);
    }

    public function test_rules_validate_unique_email(): void
    {
        $request = $this->createRequest([
            'name' => 'New User',
            'email' => $this->manager->email,
            'role' => 'User',
        ], $this->admin);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('email', $validator->errors()->toArray());
    }

    public function test_rules_accept_valid_minimal_data(): void
    {
        $request = $this->createRequest([
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'newuser@example.com',
            'role' => 'User',
            'status' => 1,
        ], $this->admin);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_rules_validate_jmbg_must_be_13_digits(): void
    {
        $request = $this->createRequest([
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'newuser@example.com',
            'role' => 'User',
            'status' => 1,
            'jmbg' => '12345',
        ], $this->admin);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('jmbg', $validator->errors()->toArray());
    }

    public function test_rules_accept_valid_jmbg(): void
    {
        $request = $this->createRequest([
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'newuser@example.com',
            'role' => 'User',
            'status' => 1,
            'jmbg' => '1234567890123',
        ], $this->admin);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_rules_reject_jmbg_with_letters(): void
    {
        $request = $this->createRequest([
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'newuser@example.com',
            'role' => 'User',
            'status' => 1,
            'jmbg' => '123456789012a',
        ], $this->admin);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('jmbg', $validator->errors()->toArray());
    }

    public function test_rules_validate_status_integer_1_2_3(): void
    {
        $request = $this->createRequest([
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'newuser@example.com',
            'role' => 'User',
            'status' => 99,
        ], $this->admin);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('status', $validator->errors()->toArray());
    }

    public function test_rules_accept_status_1_2_3(): void
    {
        foreach ([1, 2, 3] as $status) {
            $request = $this->createRequest([
                'name' => 'New User',
                'first_name' => 'New',
                'last_name' => 'User',
                'email' => 'newuser' . $status . '@example.com',
                'role' => 'User',
                'status' => $status,
            ], $this->admin);
            $validator = $this->app['validator']->make($request->all(), $request->rules());
            $this->assertFalse($validator->fails(), "Status {$status} should be valid");
        }
    }

    public function test_rules_reject_invalid_role(): void
    {
        $request = $this->createRequest([
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'newuser@example.com',
            'role' => 'NonExistentRole',
            'status' => 1,
        ], $this->admin);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('role', $validator->errors()->toArray());
    }

    public function test_rules_accept_full_valid_data(): void
    {
        $request = $this->createRequest([
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'fulluser@example.com',
            'role' => 'User',
            'status' => 1,
            'address' => 'Test Street 1',
            'city' => 'Belgrade',
            'zip_code' => '11000',
            'country' => 'RS',
            'contact_1' => '+381111234567',
            'contact_2' => '+381987654321',
            'website' => 'https://example.com',
            'jmbg' => '1234567890123',
        ], $this->admin);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_rules_reject_invalid_country_code(): void
    {
        $request = $this->createRequest([
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'countrytest@example.com',
            'role' => 'User',
            'status' => 1,
            'country' => 'XX',
        ], $this->admin);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('country', $validator->errors()->toArray());
    }

    public function test_rules_accept_null_country(): void
    {
        $request = $this->createRequest([
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'nullcountry@example.com',
            'role' => 'User',
            'status' => 1,
            'country' => null,
        ], $this->admin);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_rules_accept_valid_country_code(): void
    {
        $request = $this->createRequest([
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'validcountry@example.com',
            'role' => 'User',
            'status' => 1,
            'country' => 'RS',
        ], $this->admin);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_attributes_returns_translated_labels(): void
    {
        $request = $this->createRequest([], $this->admin);
        $attrs = $request->attributes();
        $this->assertArrayHasKey('name', $attrs);
        $this->assertArrayHasKey('email', $attrs);
        $this->assertArrayHasKey('jmbg', $attrs);
        $this->assertArrayHasKey('status', $attrs);
    }
}
