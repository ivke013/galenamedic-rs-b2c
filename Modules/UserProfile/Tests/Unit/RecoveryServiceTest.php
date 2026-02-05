<?php

namespace Modules\UserProfile\Tests\Unit;

use Modules\UserManager\App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Modules\UserProfile\App\Services\RecoveryService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RecoveryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->assignRole('admin');
    }

    public function test_send_password_reset_link_returns_success_when_sent(): void
    {
        Password::shouldReceive('sendResetLink')
            ->once()
            ->andReturn(Password::RESET_LINK_SENT);

        $service = $this->app->make(RecoveryService::class);
        $result = $service->sendPasswordResetLink($this->user, '127.0.0.1');

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('message', $result);
    }

    public function test_send_password_reset_link_returns_failure_when_status_not_sent(): void
    {
        Password::shouldReceive('sendResetLink')
            ->once()
            ->andReturn(Password::INVALID_USER);

        $service = $this->app->make(RecoveryService::class);
        $result = $service->sendPasswordResetLink($this->user, '127.0.0.1');

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('message', $result);
    }
}
