<?php

namespace Modules\UserProfile\Tests\Unit;

use Modules\UserManager\App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserProfile\App\Services\AvatarService;
use Modules\UserProfile\App\Services\UserProfileService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserProfileServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $this->user = User::factory()->create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'city' => 'Belgrade',
        ]);
        $this->user->assignRole('admin');
    }

    public function test_update_profile_details_updates_user_and_logs_activity(): void
    {
        $avatarService = $this->app->make(AvatarService::class);
        $service = new UserProfileService($avatarService);

        $data = [
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'email' => 'jane@example.com',
            'address' => null,
            'city' => 'Novi Sad',
            'zip_code' => null,
            'country' => null,
            'contact_1' => null,
            'contact_2' => null,
            'website' => null,
            'jmbg' => null,
        ];

        $updated = $service->updateProfileDetails($this->user, $data, null, false, '127.0.0.1');

        $this->assertSame('Jane', $updated->first_name);
        $this->assertSame('Smith', $updated->last_name);
        $this->assertSame('jane@example.com', $updated->email);
        $this->assertSame('Novi Sad', $updated->city);
        $this->assertDatabaseHas('activity_log', [
            'description' => 'updated profile details',
            'log_name' => 'userprofile',
            'causer_id' => $this->user->id,
        ]);
    }

    public function test_update_profile_details_with_avatar_remove_clears_avatar(): void
    {
        $this->user->update(['avatar' => 'avatars/old.jpg']);
        $avatarService = $this->app->make(AvatarService::class);
        $service = new UserProfileService($avatarService);

        $data = [
            'first_name' => $this->user->first_name,
            'last_name' => $this->user->last_name,
            'email' => $this->user->email,
            'address' => null,
            'city' => null,
            'zip_code' => null,
            'country' => null,
            'contact_1' => null,
            'contact_2' => null,
            'website' => null,
            'jmbg' => null,
        ];

        $updated = $service->updateProfileDetails($this->user, $data, null, true, '127.0.0.1');

        $this->assertNull($updated->avatar);
    }
}
