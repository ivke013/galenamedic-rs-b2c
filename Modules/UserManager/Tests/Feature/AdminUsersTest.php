<?php

namespace Modules\UserManager\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Core\Database\Seeders\CountriesSeeder;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Enums\UserStatus;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\Tests\UserManagerTestSetup;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Feature tests for admin users page: /admin/users
 * Covers: display, fields from DB, filtering, add, delete, edit, view, pagination, AJAX.
 */
class AdminUsersTest extends TestCase
{
    use RefreshDatabase, UserManagerTestSetup;

    protected function setUp(): void
    {
        parent::setUp();
        Store::create([
            'name' => 'Default',
            'domain' => 'localhost',
            'code' => 'DEFAULT',
            'is_active' => true,
            'is_default' => true,
            'locale' => 'en',
            'timezone' => 'UTC',
        ]);
        Theme::set('admin-default');
        $this->seed(CountriesSeeder::class);
        $this->seedRolesAndPermissions();
        $this->createTestUsers();
    }

    public function test_guest_cannot_access_users_index(): void
    {
        $response = $this->get(route('admin.users.index'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_users_index_requires_users_view_permission(): void
    {
        $noPermission = User::factory()->create();
        $noPermission->assignRole('User');

        $response = $this->actingAs($noPermission)->get(route('admin.users.index'));
        $response->assertForbidden();
    }

    public function test_users_index_displays_for_super_admin(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index'));
        $response->assertOk();
        $response->assertViewIs('usermanager::users.index');
    }

    public function test_users_index_displays_for_admin_with_users_view(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));
        $response->assertOk();
        $response->assertViewIs('usermanager::users.index');
    }

    public function test_users_index_displays_all_visible_fields_from_database(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index'));

        $response->assertOk();

        foreach ([$this->superAdmin, $this->admin, $this->manager, $this->user] as $u) {
            $response->assertSee($u->full_name, false);
            $response->assertSee($u->email, false);
        }
        foreach ($this->manager->roles as $role) {
            $response->assertSee($role->name, false);
        }
        $response->assertSee(__('usermanager::usermanager.status'), false);
        $response->assertSee(__('usermanager::usermanager.avatar'), false);
        $response->assertSee(__('usermanager::usermanager.email_verified'), false);
        $response->assertSee(__('usermanager::usermanager.last_login'), false);
        $response->assertSee(__('usermanager::usermanager.created_at'), false);
        $response->assertSee(__('usermanager::usermanager.actions'), false);
    }

    public function test_users_index_displays_add_user_button_when_user_has_create_permission(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));
        $response->assertOk();
        $response->assertSee(__('usermanager::usermanager.add_user'), false);
    }

    public function test_users_index_filters_by_search(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index', ['q' => 'manager']));
        $response->assertOk();
        $response->assertSee('Manager Demo', false);
        $response->assertSee('manager@example.com', false);
    }

    public function test_users_index_filters_by_role(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index', ['role' => 'Manager']));
        $response->assertOk();
        $viewUsers = $response->viewData('users');
        $this->assertGreaterThanOrEqual(1, $viewUsers->count());
        foreach ($viewUsers as $u) {
            $this->assertTrue($u->hasRole('Manager'));
        }
    }

    public function test_users_index_filters_by_status(): void
    {
        $this->manager->update(['status' => UserStatus::Disabled]);
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index', ['status' => UserStatus::Disabled->value]));
        $response->assertOk();
        $viewUsers = $response->viewData('users');
        foreach ($viewUsers as $u) {
            $this->assertEquals(UserStatus::Disabled, $u->status);
        }
    }

    public function test_users_index_filters_by_email_verification(): void
    {
        $unverified = User::factory()->unverified()->create(['email' => 'unverified@example.com']);
        $unverified->assignRole('User');

        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index', ['email_verification' => 'not_verified']));
        $response->assertOk();
        $viewUsers = $response->viewData('users');
        $this->assertTrue($viewUsers->contains('id', $unverified->id));
    }

    public function test_users_index_filters_by_created_date_range(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index', [
            'created_from' => now()->subDays(10)->format('Y-m-d'),
            'created_to' => now()->addDays(1)->format('Y-m-d'),
        ]));
        $response->assertOk();
    }

    public function test_users_index_pagination(): void
    {
        User::factory()->count(20)->create()->each(fn ($u) => $u->assignRole('User'));

        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index', ['per_page' => 5, 'page' => 1]));
        $response->assertOk();
        $viewUsers = $response->viewData('users');
        $this->assertLessThanOrEqual(5, $viewUsers->count());
        $this->assertTrue($viewUsers->hasPages());
        $response->assertSee('Showing', false);
    }

    public function test_users_index_ajax_returns_json_with_rows_and_pagination(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index'), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ]);
        $response->assertOk();
        $response->assertJsonStructure(['rows', 'pagination_summary', 'pagination']);
    }

    public function test_create_user_requires_users_create_permission(): void
    {
        $manager = $this->manager;
        $response = $this->actingAs($manager)->post(route('admin.users.store'), [
            'name' => 'New User',
            'email' => 'new@example.com',
            'role' => 'User',
        ]);
        $response->assertForbidden();
    }

    public function test_store_creates_user_with_valid_data(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'New User',
            'first_name' => 'New',
            'last_name' => 'User',
            'email' => 'newuser@example.com',
            'role' => 'User',
            'status' => 1,
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
        $created = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->hasRole('User'));
    }

    public function test_store_creates_user_with_all_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Full User',
            'first_name' => 'Full',
            'last_name' => 'User',
            'email' => 'fulluser@example.com',
            'role' => 'User',
            'status' => 1,
            'address' => 'Test Street 1',
            'city' => 'Belgrade',
            'zip_code' => '11000',
            'country' => 'RS',
            'contact_1' => '+381111234567',
            'contact_2' => '+381987654321',
            'website' => 'https://example.com',
            'jmbg' => '1234567890123',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $created = User::where('email', 'fulluser@example.com')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->hasRole('User'));
        $this->assertEquals('Full User', $created->name);
        $this->assertEquals('Full', $created->first_name);
        $this->assertEquals('User', $created->last_name);
        $this->assertEquals('Test Street 1', $created->address);
        $this->assertEquals('Belgrade', $created->city);
        $this->assertEquals('11000', $created->zip_code);
        $this->assertEquals('RS', $created->country);
        $this->assertEquals('+381111234567', $created->contact_1);
        $this->assertEquals('+381987654321', $created->contact_2);
        $this->assertEquals('https://example.com', $created->website);
        $this->assertEquals('1234567890123', $created->jmbg);
        $this->assertEquals(UserStatus::Active, $created->status);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => '',
            'first_name' => '',
            'last_name' => '',
            'email' => '',
            'role' => '',
            'status' => '',
        ]);
        $response->assertSessionHasErrors(['name', 'first_name', 'last_name', 'email', 'role', 'status']);
    }

    public function test_store_validates_jmbg_format(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Test User',
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'jmbgtest@example.com',
            'role' => 'User',
            'status' => 1,
            'jmbg' => '12345',
        ]);
        $response->assertSessionHasErrors(['jmbg']);
    }

    public function test_store_validates_unique_email(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Duplicate',
            'first_name' => 'Dup',
            'last_name' => 'User',
            'email' => $this->manager->email,
            'role' => 'User',
            'status' => 1,
        ]);
        $response->assertSessionHasErrors(['email']);
    }

    public function test_admin_cannot_assign_admin_role_when_creating_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));
        $response->assertOk();
        $assignable = $response->viewData('assignableRolesForCreate');
        $this->assertArrayNotHasKey('Admin', $assignable);
        $this->assertArrayNotHasKey('Super Admin', $assignable);
    }

    public function test_edit_user_requires_users_update_permission(): void
    {
        $manager = $this->manager;
        $response = $this->actingAs($manager)->post(route('admin.user-profile.role.update'), [
            'view_user_id' => $this->user->id,
            'role' => 'Manager',
        ]);
        $response->assertForbidden();
    }

    public function test_profile_overview_displays_for_admin_editing_other_user(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.user-profile.overview.user', $this->manager));
        $response->assertOk();
        $response->assertSee($this->manager->name, false);
        $response->assertSee($this->manager->email, false);
    }

    public function test_update_role_modifies_user_role(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.user-profile.role.update'), [
            'view_user_id' => $this->user->id,
            'role' => 'Manager',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->user->refresh();
        $this->assertTrue($this->user->hasRole('Manager'));
    }

    public function test_show_user_redirects_to_user_profile_overview(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.show', $this->user));
        $response->assertRedirect(route('admin.user-profile.overview.user', $this->user));
    }

    public function test_show_user_requires_users_view_permission(): void
    {
        $noPermission = User::factory()->create();
        $noPermission->assignRole('User');

        $response = $this->actingAs($noPermission)->get(route('admin.users.show', $this->user));
        $response->assertForbidden();
    }

    public function test_destroy_deletes_user_when_authorized(): void
    {
        $userToDelete = User::factory()->create(['email' => 'todelete@example.com']);
        $userToDelete->assignRole('User');

        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $userToDelete));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
        $this->assertSoftDeleted('users', ['email' => 'todelete@example.com']);
    }

    public function test_destroy_forbidden_for_super_admin_target(): void
    {
        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->superAdmin));
        $response->assertForbidden();
    }

    public function test_restore_requires_users_delete_permission(): void
    {
        $userToRestore = User::factory()->create(['email' => 'torestore@example.com']);
        $userToRestore->assignRole('User');
        $userToRestore->delete();

        $this->manager->givePermissionTo('users.view');
        $response = $this->actingAs($this->manager)->patch(route('admin.users.restore', $userToRestore));
        $response->assertForbidden();
    }

    public function test_restore_restores_soft_deleted_user(): void
    {
        $userToRestore = User::factory()->create(['email' => 'torestore@example.com']);
        $userToRestore->assignRole('User');
        $userToRestore->delete();

        $response = $this->actingAs($this->admin)->patch(route('admin.users.restore', $userToRestore));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
        $this->assertNull(User::withTrashed()->find($userToRestore->id)->deleted_at);
    }

    public function test_restore_forbidden_for_super_admin_target(): void
    {
        $this->superAdmin->delete();

        $response = $this->actingAs($this->admin)->patch(route('admin.users.restore', $this->superAdmin));
        $response->assertForbidden();
    }

    public function test_check_email_returns_available_when_email_does_not_exist(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.check-email', ['email' => 'newemail@example.com']));
        $response->assertOk();
        $response->assertJson(['available' => true]);
    }

    public function test_check_email_returns_unavailable_when_email_exists(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.check-email', ['email' => $this->user->email]));
        $response->assertOk();
        $response->assertJson(['available' => false]);
    }

    public function test_check_email_returns_available_when_empty(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.check-email', ['email' => '']));
        $response->assertOk();
        $response->assertJson(['available' => true]);
    }

    public function test_check_email_requires_users_create_permission(): void
    {
        $response = $this->actingAs($this->manager)->get(route('admin.users.check-email', ['email' => 'test@example.com']));
        $response->assertForbidden();
    }

    public function test_store_returns_json_when_ajax_request(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('admin.users.store'), [
            'name' => 'AJAX User',
            'first_name' => 'AJAX',
            'last_name' => 'User',
            'email' => 'ajaxuser@example.com',
            'role' => 'User',
            'status' => 1,
        ]);

        $response->assertCreated();
        $response->assertJson(['success' => true]);
        $this->assertDatabaseHas('users', ['email' => 'ajaxuser@example.com']);
    }

    public function test_users_index_filters_by_trashed_with(): void
    {
        $deletedUser = User::factory()->create(['email' => 'deleted@example.com']);
        $deletedUser->assignRole('User');
        $deletedUser->delete();

        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index', ['trashed' => 'with']));
        $response->assertOk();
        $viewUsers = $response->viewData('users');
        $this->assertTrue($viewUsers->contains('id', $deletedUser->id));
    }

    public function test_users_index_filters_by_trashed_only(): void
    {
        $deletedUser = User::factory()->create(['email' => 'onlytrashed@example.com']);
        $deletedUser->assignRole('User');
        $deletedUser->delete();

        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index', ['trashed' => 'only']));
        $response->assertOk();
        $viewUsers = $response->viewData('users');
        $this->assertTrue($viewUsers->contains('id', $deletedUser->id));
        foreach ($viewUsers as $u) {
            $this->assertNotNull($u->deleted_at);
        }
    }

    public function test_toggle_status_changes_user_status(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.toggle-status', $this->user));
        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->user->refresh();
        $this->assertEquals(UserStatus::Disabled, $this->user->status);
    }

    public function test_users_index_supports_sorting(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index', [
            'sort' => 'name',
            'sort_dir' => 'asc',
        ]));
        $response->assertOk();
    }

    // --- reset-password (sendResetLink) ---

    public function test_reset_password_requires_users_update_permission(): void
    {
        $response = $this->actingAs($this->manager)->post(route('admin.users.reset-password', $this->user));
        $response->assertForbidden();
    }

    public function test_reset_password_respects_hierarchy_admin_cannot_reset_super_admin(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.reset-password', $this->superAdmin));
        $response->assertForbidden();
    }

    public function test_reset_password_redirects_on_success(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $response = $this->actingAs($this->admin)->post(route('admin.users.reset-password', $this->user));
        $response->assertRedirect(route('admin.users.index'));
    }

    public function test_reset_password_returns_json_when_requested(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $response = $this->actingAs($this->admin)->postJson(route('admin.users.reset-password', $this->user));
        $response->assertOk();
        $response->assertJson(['success' => true]);
    }

    // --- resend-verification ---

    public function test_resend_verification_requires_users_update_permission(): void
    {
        $unverified = User::factory()->unverified()->create(['email' => 'resendtest@example.com']);
        $unverified->assignRole('User');

        $response = $this->actingAs($this->manager)->post(route('admin.users.resend-verification', $unverified));
        $response->assertForbidden();
    }

    public function test_resend_verification_respects_hierarchy_admin_cannot_resend_for_super_admin(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.resend-verification', $this->superAdmin));
        $response->assertForbidden();
    }

    public function test_resend_verification_redirects_on_success(): void
    {
        $unverified = User::factory()->unverified()->create(['email' => 'resendok@example.com']);
        $unverified->assignRole('User');

        \Illuminate\Support\Facades\Notification::fake();

        $response = $this->actingAs($this->admin)->post(route('admin.users.resend-verification', $unverified));
        $response->assertRedirect(route('admin.users.index'));
    }

    public function test_resend_verification_already_verified_returns_success_message(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.resend-verification', $this->user));
        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
    }

    public function test_resend_verification_returns_json_when_requested(): void
    {
        $unverified = User::factory()->unverified()->create(['email' => 'resendjson@example.com']);
        $unverified->assignRole('User');

        \Illuminate\Support\Facades\Notification::fake();

        $response = $this->actingAs($this->admin)->postJson(route('admin.users.resend-verification', $unverified));
        $response->assertOk();
        $response->assertJson(['success' => true]);
    }

    // --- export ---

    public function test_export_excel_returns_successful_response(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.export', ['format' => 'excel']));
        $response->assertOk();
        $this->assertStringContainsString('spreadsheet', $response->headers->get('Content-Type') ?? '');
    }

    public function test_export_csv_returns_successful_response(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.export', ['format' => 'csv']));
        $response->assertOk();
        $response->assertHeader('Content-Disposition');
    }

    public function test_export_pdf_returns_successful_response(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.export', ['format' => 'pdf']));
        $response->assertOk();
        $response->assertHeader('Content-Disposition');
    }

    public function test_export_filters_by_search(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.export', [
            'format' => 'csv',
            'q' => 'manager',
        ]));
        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('Manager Demo', $content);
        $this->assertStringContainsString('manager@example.com', $content);
    }

    public function test_export_filters_by_role(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.export', [
            'format' => 'csv',
            'role' => 'Manager',
        ]));
        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('Manager', $content);
    }

    // --- create/edit separate pages ---

    public function test_create_page_displays_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.create'));
        $response->assertOk();
        $response->assertViewIs('usermanager::users.create');
        $response->assertSee(__('usermanager::usermanager.add_user'), false);
    }

    public function test_profile_overview_page_displays_user_data(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.user-profile.overview.user', $this->user));
        $response->assertOk();
        $response->assertSee($this->user->name, false);
        $response->assertSee($this->user->email, false);
    }

    public function test_roles_create_page_displays_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.roles.create'));
        $response->assertOk();
        $response->assertViewIs('usermanager::roles.create');
        $response->assertSee(__('usermanager::usermanager.add_role'), false);
    }

    public function test_roles_edit_page_displays_form(): void
    {
        $managerRole = Role::where('name', 'Manager')->first();
        $response = $this->actingAs($this->admin)->get(route('admin.roles.edit', $managerRole));
        $response->assertOk();
        $response->assertViewIs('usermanager::roles.edit');
        $response->assertSee('Manager', false);
    }

    // --- impersonation ---

    public function test_impersonate_requires_users_update_permission(): void
    {
        $response = $this->actingAs($this->manager)->post(route('admin.users.impersonate', $this->user));
        $response->assertForbidden();
    }

    public function test_impersonate_logs_in_as_target_user(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.impersonate', $this->user));
        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('impersonate:original_user_id', $this->admin->id);
        $this->assertEquals($this->user->id, auth()->id());
    }

    public function test_impersonate_self_forbidden(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.impersonate', $this->admin));
        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('error');
        $this->assertEquals($this->admin->id, auth()->id());
    }

    public function test_leave_impersonation_restores_original_admin(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.impersonate', $this->user));
        $this->assertEquals($this->user->id, auth()->id());

        $response = $this->actingAs($this->user)->post(route('admin.users.leave-impersonation'));
        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
        $this->assertEquals($this->admin->id, auth()->id());
    }

    public function test_impersonating_admin_can_access_admin_actions(): void
    {
        $target = User::factory()->create(['email' => 'impersonate-target@example.com']);
        $target->assignRole('User');

        $this->actingAs($this->superAdmin)->post(route('admin.users.impersonate', $target));
        $this->assertEquals($target->id, auth()->id());

        // As impersonated user, original admin (super admin) permissions apply - can send reset link
        $response = $this->actingAs($target)->post(route('admin.users.reset-password', $target));
        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
    }

    public function test_admin_update_user_password_via_profile(): void
    {
        $newPassword = 'NewSecurePass123!';
        $response = $this->actingAs($this->admin)->post(route('admin.user-profile.password.update'), [
            'view_user_id' => $this->user->id,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($newPassword, $this->user->fresh()->password));
    }

    // --- 2FA admin management ---

    public function test_enable_two_factor_requires_users_update_permission(): void
    {
        $response = $this->actingAs($this->manager)->post(route('admin.users.two-factor.enable', $this->user));
        $response->assertForbidden();
    }

    public function test_enable_two_factor_sets_confirmed_at(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.two-factor.enable', $this->user));
        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertNotNull($this->user->fresh()->two_factor_confirmed_at);
    }

    public function test_disable_two_factor_clears_confirmed_at(): void
    {
        $this->user->update(['two_factor_confirmed_at' => now()]);
        $response = $this->actingAs($this->admin)->post(route('admin.users.two-factor.disable', $this->user));
        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertNull($this->user->fresh()->two_factor_confirmed_at);
    }
}
