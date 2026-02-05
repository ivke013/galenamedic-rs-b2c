<?php

namespace Modules\UserProfile\Tests\Unit;

use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Models\UserSession;
use App\Services\UserSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserProfile\App\Services\UserProfileSessionService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserProfileSessionServiceTest extends TestCase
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

    public function test_revoke_session_deletes_session_and_logs(): void
    {
        $session = UserSession::create([
            'user_id' => $this->user->id,
            'session_id' => 'other-session-id',
            'ip_address' => '192.168.1.1',
            'last_activity' => now(),
        ]);
        $appSessionService = $this->createMock(UserSessionService::class);
        $appSessionService->expects($this->once())
            ->method('invalidateSessionById')
            ->with('other-session-id');
        $this->app->instance(UserSessionService::class, $appSessionService);

        $service = new UserProfileSessionService($appSessionService);
        $service->revokeSession($this->user, (int) $session->id, '127.0.0.1');

        $this->assertDatabaseMissing('user_sessions', ['id' => $session->id]);
        $this->assertDatabaseHas('activity_log', [
            'description' => 'revoked session',
            'log_name' => 'userprofile',
            'causer_id' => $this->user->id,
        ]);
    }

    public function test_revoke_all_sessions_deletes_all_and_logs(): void
    {
        UserSession::create([
            'user_id' => $this->user->id,
            'session_id' => 's1',
            'last_activity' => now(),
        ]);
        UserSession::create([
            'user_id' => $this->user->id,
            'session_id' => 's2',
            'last_activity' => now(),
        ]);
        $appSessionService = $this->createMock(UserSessionService::class);
        $appSessionService->expects($this->exactly(2))
            ->method('invalidateSessionById');
        $this->app->instance(UserSessionService::class, $appSessionService);

        $service = new UserProfileSessionService($appSessionService);
        $count = $service->revokeAllSessions($this->user);

        $this->assertSame(2, $count);
        $this->assertDatabaseMissing('user_sessions', ['user_id' => $this->user->id]);
        $this->assertDatabaseHas('activity_log', [
            'description' => 'revoked all sessions',
            'log_name' => 'userprofile',
            'causer_id' => $this->user->id,
        ]);
    }
}
