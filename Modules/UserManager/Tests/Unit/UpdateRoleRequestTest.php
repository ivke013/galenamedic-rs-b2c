<?php

namespace Modules\UserManager\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserManager\App\Http\Requests\UpdateRoleRequest;
use Modules\UserManager\Tests\UserManagerTestSetup;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UpdateRoleRequestTest extends TestCase
{
    use RefreshDatabase, UserManagerTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRolesAndPermissions();
        $this->createTestUsers();
    }

    public function test_update_role_request_validates_required_name(): void
    {
        $role = Role::where('name', 'Manager')->first();
        $request = new UpdateRoleRequest();
        $request->merge(['name' => '', 'permissions' => []]);
        $route = new class($role) extends \Illuminate\Routing\Route {
            public function __construct(private $role) { parent::__construct(['POST'], 'roles/{role}', fn () => null); }
            public function parameter($key, $default = null) { return $key === 'role' ? $this->role : $default; }
        };
        $request->setRouteResolver(fn () => $route);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);

        $validator = $this->app['validator']->make(
            $request->all(),
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function test_update_role_request_accepts_same_name(): void
    {
        $role = Role::where('name', 'Manager')->first();
        Permission::firstOrCreate(['name' => 'users.view', 'guard_name' => 'web']);
        $request = new UpdateRoleRequest();
        $request->merge(['name' => 'Manager', 'permissions' => ['users.view']]);
        $route = new class($role) extends \Illuminate\Routing\Route {
            public function __construct(private $role) { parent::__construct(['POST'], 'roles/{role}', fn () => null); }
            public function parameter($key, $default = null) { return $key === 'role' ? $this->role : $default; }
        };
        $request->setRouteResolver(fn () => $route);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);

        $validator = $this->app['validator']->make(
            $request->all(),
            $request->rules()
        );

        $this->assertFalse($validator->fails());
    }

    public function test_update_role_request_validates_unique_name_conflict(): void
    {
        $role = Role::where('name', 'Manager')->first();
        $request = new UpdateRoleRequest();
        $request->merge(['name' => 'Admin', 'permissions' => []]);
        $route = new class($role) extends \Illuminate\Routing\Route {
            public function __construct(private $role) { parent::__construct(['POST'], 'roles/{role}', fn () => null); }
            public function parameter($key, $default = null) { return $key === 'role' ? $this->role : $default; }
        };
        $request->setRouteResolver(fn () => $route);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);

        $validator = $this->app['validator']->make(
            $request->all(),
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }
}
