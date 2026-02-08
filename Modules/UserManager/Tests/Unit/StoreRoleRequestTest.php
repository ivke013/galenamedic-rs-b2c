<?php

namespace Modules\UserManager\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserManager\App\Http\Requests\StoreRoleRequest;
use Modules\UserManager\Tests\UserManagerTestSetup;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StoreRoleRequestTest extends TestCase
{
    use RefreshDatabase, UserManagerTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
        $this->createTestUsers();
    }

    public function test_store_role_request_validates_required_name(): void
    {
        $request = new StoreRoleRequest();
        $request->merge(['name' => '', 'permissions' => []]);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);

        $validator = $this->app['validator']->make(
            $request->all(),
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function test_store_role_request_validates_unique_name(): void
    {
        $request = new StoreRoleRequest();
        $request->merge(['name' => 'Admin', 'permissions' => []]);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);

        $validator = $this->app['validator']->make(
            $request->all(),
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function test_store_role_request_accepts_valid_data(): void
    {
        $perm = Permission::firstOrCreate(['name' => 'users.view', 'guard_name' => 'web']);
        $request = new StoreRoleRequest();
        $request->merge(['name' => 'Editor', 'permissions' => ['users.view']]);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);

        $validator = $this->app['validator']->make(
            $request->all(),
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }
}
