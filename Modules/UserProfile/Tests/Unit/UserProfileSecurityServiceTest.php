<?php

namespace Modules\UserProfile\Tests\Unit;

use Modules\UserManager\App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\UserProfile\App\Services\UserProfileSecurityService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserProfileSecurityServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $this->user = User::factory()->create(['password' => Hash::make('password')]);
        $this->user->assignRole('admin');
    }

    public function test_change_password_hashes_password_and_logs_activity(): void
    {
        $service = $this->app->make(UserProfileSecurityService::class);
        $service->changePassword($this->user, 'NewSecurePass1!', false, 'password', '127.0.0.1');

        $this->assertTrue(Hash::check('NewSecurePass1!', $this->user->fresh()->password));
        $this->assertDatabaseHas('activity_log', [
            'description' => 'changed password',
            'log_name' => 'userprofile',
            'causer_id' => $this->user->id,
        ]);
    }

    public function test_enable_two_factor_sets_confirmed_at_and_logs(): void
    {
        $service = $this->app->make(UserProfileSecurityService::class);
        $service->enableTwoFactor($this->user, '127.0.0.1');

        $this->assertNotNull($this->user->fresh()->two_factor_confirmed_at);
        $this->assertDatabaseHas('activity_log', [
            'description' => 'enabled two factor authentication',
            'log_name' => 'userprofile',
            'causer_id' => $this->user->id,
        ]);
    }

    public function test_disable_two_factor_clears_confirmed_at_and_logs(): void
    {
        $this->user->update(['two_factor_confirmed_at' => now()]);
        $service = $this->app->make(UserProfileSecurityService::class);
        $service->disableTwoFactor($this->user, '127.0.0.1');

        $this->assertNull($this->user->fresh()->two_factor_confirmed_at);
        $this->assertDatabaseHas('activity_log', [
            'description' => 'disabled two factor authentication',
            'log_name' => 'userprofile',
            'causer_id' => $this->user->id,
        ]);
    }
}
