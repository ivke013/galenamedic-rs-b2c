<?php

namespace Modules\UserProfile\Tests\Unit;

use Modules\UserManager\App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserProfile\App\Services\UserProfileSettingsService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserProfileSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $this->user = User::factory()->create(['backup_email' => null]);
        $this->user->assignRole('admin');
    }

    public function test_update_backup_email_saves_and_logs(): void
    {
        $service = $this->app->make(UserProfileSettingsService::class);
        $service->updateBackupEmail($this->user, 'backup@example.com', '127.0.0.1');

        $this->assertSame('backup@example.com', $this->user->fresh()->backup_email);
        $this->assertDatabaseHas('activity_log', [
            'description' => 'updated backup email',
            'log_name' => 'userprofile',
            'causer_id' => $this->user->id,
        ]);
    }

    public function test_update_backup_email_clears_when_null(): void
    {
        $this->user->update(['backup_email' => 'old@example.com']);
        $service = $this->app->make(UserProfileSettingsService::class);
        $service->updateBackupEmail($this->user, null, '127.0.0.1');

        $this->assertNull($this->user->fresh()->backup_email);
    }
}
