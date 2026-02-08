<?php

namespace Modules\UserManager\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserManager\App\Enums\UserStatus;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\UserManagerService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagerServiceTest extends TestCase
{
    use RefreshDatabase;

    protected UserManagerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = ['users.view', 'roles.view'];
        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']);
        $role->syncPermissions($permissions);

        $this->service = app(UserManagerService::class);
    }

    public function test_paginate_returns_users(): void
    {
        User::factory()->count(5)->create()->each(fn ($u) => $u->assignRole('User'));

        $result = $this->service->paginate(10, []);
        $this->assertGreaterThanOrEqual(5, $result->total());
        $this->assertLessThanOrEqual(10, $result->count());
    }

    public function test_paginate_respects_per_page(): void
    {
        User::factory()->count(25)->create()->each(fn ($u) => $u->assignRole('User'));

        $result = $this->service->paginate(5, []);
        $this->assertEquals(5, $result->count());
        $this->assertEquals(25, $result->total());
    }

    public function test_paginate_filter_by_search(): void
    {
        User::factory()->create(['name' => 'John Doe', 'email' => 'john@example.com'])->assignRole('User');
        User::factory()->create(['name' => 'Jane Smith', 'email' => 'jane@example.com'])->assignRole('User');

        $result = $this->service->paginate(10, ['search' => 'John']);
        $this->assertEquals(1, $result->total());
        $this->assertEquals('John Doe', $result->first()->name);
    }

    public function test_paginate_filter_by_role(): void
    {
        $managerRole = Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        User::factory()->create(['email' => 'manager@example.com'])->assignRole('Manager');
        User::factory()->create(['email' => 'user@example.com'])->assignRole('User');

        $result = $this->service->paginate(10, ['role' => 'Manager']);
        $this->assertEquals(1, $result->total());
        $this->assertTrue($result->first()->hasRole('Manager'));
    }

    public function test_paginate_filter_by_status(): void
    {
        User::factory()->create(['email' => 'active@example.com', 'status' => UserStatus::Active])->assignRole('User');
        User::factory()->create(['email' => 'disabled@example.com', 'status' => UserStatus::Disabled])->assignRole('User');

        $result = $this->service->paginate(10, ['status' => UserStatus::Disabled->value]);
        $this->assertEquals(1, $result->total());
        $this->assertEquals(UserStatus::Disabled, $result->first()->status);
    }

    public function test_paginate_filter_by_email_verification(): void
    {
        User::factory()->create(['email' => 'verified@example.com'])->assignRole('User');
        User::factory()->unverified()->create(['email' => 'unverified@example.com'])->assignRole('User');

        $result = $this->service->paginate(10, ['email_verification' => 'not_verified']);
        $this->assertEquals(1, $result->total());
        $this->assertNull($result->first()->email_verified_at);
    }

    public function test_paginate_filter_by_created_date_range(): void
    {
        $old = User::factory()->create([
            'email' => 'old@example.com',
            'created_at' => now()->subDays(20),
        ]);
        $old->assignRole('User');

        User::factory()->create([
            'email' => 'recent@example.com',
            'created_at' => now()->subDays(2),
        ])->assignRole('User');

        $result = $this->service->paginate(10, [
            'created_from' => now()->subDays(15)->format('Y-m-d'),
            'created_to' => now()->format('Y-m-d'),
        ]);
        $this->assertEquals(1, $result->total());
        $this->assertEquals('recent@example.com', $result->first()->email);
    }

    public function test_export_returns_collection(): void
    {
        User::factory()->count(3)->create()->each(fn ($u) => $u->assignRole('User'));

        $result = $this->service->export([]);
        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $result);
        $this->assertGreaterThanOrEqual(3, $result->count());
    }

    public function test_export_applies_filters(): void
    {
        User::factory()->create(['name' => 'Alice', 'email' => 'alice@example.com'])->assignRole('User');
        User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com'])->assignRole('User');

        $result = $this->service->export(['search' => 'Alice']);
        $this->assertEquals(1, $result->count());
        $this->assertEquals('Alice', $result->first()->name);
    }

    public function test_paginate_filter_by_trashed_with(): void
    {
        $active = User::factory()->create(['email' => 'active-trash@example.com'])->assignRole('User');
        $deleted = User::factory()->create(['email' => 'deleted-trash@example.com'])->assignRole('User');
        $deleted->delete();

        $result = $this->service->paginate(20, ['trashed' => 'with']);
        $this->assertTrue($result->contains('id', $active->id));
        $this->assertTrue($result->contains('id', $deleted->id));
    }

    public function test_paginate_filter_by_trashed_only(): void
    {
        $active = User::factory()->create(['email' => 'active-only@example.com'])->assignRole('User');
        $deleted = User::factory()->create(['email' => 'deleted-only@example.com'])->assignRole('User');
        $deleted->delete();

        $result = $this->service->paginate(20, ['trashed' => 'only']);
        $this->assertFalse($result->contains('id', $active->id));
        $this->assertTrue($result->contains('id', $deleted->id));
    }

    public function test_paginate_excludes_trashed_by_default(): void
    {
        $active = User::factory()->create(['email' => 'active-default@example.com'])->assignRole('User');
        $deleted = User::factory()->create(['email' => 'deleted-default@example.com'])->assignRole('User');
        $deleted->delete();

        $result = $this->service->paginate(20, []);
        $this->assertTrue($result->contains('id', $active->id));
        $this->assertFalse($result->contains('id', $deleted->id));
    }
}
