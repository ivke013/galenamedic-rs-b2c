<?php

namespace Tests\Feature;

use App\Http\Middleware\SetAdminLanguage;
use Modules\UserManager\App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Modules\Store\App\Models\Store::create([
            'name' => 'Default',
            'domain' => 'localhost',
            'code' => 'DEFAULT',
            'is_active' => true,
            'is_default' => true,
            'locale' => 'en',
            'timezone' => 'UTC',
        ]);
        $this->withoutMiddleware(SetAdminLanguage::class);
    }

    public function test_login_creates_activity_log_entry(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticated();

        $activity = Activity::where('log_name', 'auth')
            ->where('description', 'logged in')
            ->where('causer_id', $user->id)
            ->where('causer_type', $user->getMorphClass())
            ->first();

        $this->assertNotNull($activity);
    }

    public function test_registration_creates_activity_log_entry(): void
    {
        $response = $this->post('/register', [
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'newuser@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => true,
        ]);

        $response->assertRedirect();
        $user = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($user);

        $activity = Activity::where('log_name', 'auth')
            ->where('description', 'registered')
            ->where('causer_id', $user->id)
            ->where('causer_type', $user->getMorphClass())
            ->first();

        $this->assertNotNull($activity);
    }

    public function test_failed_login_creates_activity_log_entry(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();

        $activity = Activity::where('log_name', 'auth')
            ->where('description', 'failed login attempt')
            ->first();

        $this->assertNotNull($activity);
        $this->assertEquals($user->email, $activity->properties['email'] ?? null);
    }

    public function test_activity_log_index_returns_json_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/admin/activity-logs');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data',
            ])
            ->assertJson(['success' => true]);
    }

    public function test_activity_log_index_respects_limit_parameter(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/admin/activity-logs?limit=5');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertLessThanOrEqual(5, is_array($data) ? count($data) : 0);
    }

    public function test_mark_all_as_read_updates_user_and_redirects(): void
    {
        $user = User::factory()->create(['activity_log_read_at' => null]);

        $response = $this->actingAs($user)->post(route('admin.activity-logs.mark-read'), [
            '_token' => csrf_token(),
        ]);

        $response->assertRedirect();

        $user->refresh();
        $this->assertNotNull($user->activity_log_read_at);
    }

    public function test_activity_log_index_requires_authentication(): void
    {
        $response = $this->getJson('/admin/activity-logs');

        $response->assertStatus(401);
    }

    public function test_mark_all_as_read_requires_authentication(): void
    {
        $response = $this->post(route('admin.activity-logs.mark-read'), [
            '_token' => csrf_token(),
        ]);

        $response->assertRedirect(route('admin.login'));
    }
}
