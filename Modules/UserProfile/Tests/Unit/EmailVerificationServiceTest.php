<?php

namespace Modules\UserProfile\Tests\Unit;

use Modules\UserManager\App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserProfile\App\Services\EmailVerificationService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailVerificationServiceTest extends TestCase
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

    public function test_resend_when_already_verified_returns_success_and_already_verified(): void
    {
        $this->user->update(['email_verified_at' => now()]);
        $service = $this->app->make(EmailVerificationService::class);

        $result = $service->resend($this->user, '127.0.0.1');

        $this->assertTrue($result['success']);
        $this->assertTrue($result['already_verified'] ?? false);
        $this->assertArrayHasKey('message', $result);
    }

    public function test_resend_when_not_verified_sends_and_returns_success(): void
    {
        $unverified = User::factory()->unverified()->create();
        $unverified->assignRole('admin');
        $this->assertFalse($unverified->hasVerifiedEmail());
        $service = $this->app->make(EmailVerificationService::class);

        $result = $service->resend($unverified, '127.0.0.1');

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('message', $result);
        $this->assertDatabaseHas('activity_log', [
            'description' => 'requested email verification resend',
            'log_name' => 'userprofile',
            'causer_id' => $unverified->id,
        ]);
    }
}
