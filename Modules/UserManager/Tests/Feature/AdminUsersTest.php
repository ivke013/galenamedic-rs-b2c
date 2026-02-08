<?php

namespace Modules\UserManager\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        Theme::set('admin-default');
        $this->seedRolesAndPermissions();
        $this->createTestUsers();
    }

    public function test_guest_cannot_access_users_index(): void
    {
        $response = $this->get(route('admin.users.index'));
        $response->assertRedirect(route('login'));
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
            'email' => 'newuser@example.com',
            'role' => 'User',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
        $created = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->hasRole('User'));
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => '',
            'email' => '',
            'role' => 'User',
        ]);
        $response->assertSessionHasErrors(['name', 'email']);
    }

    public function test_store_validates_unique_email(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Duplicate',
            'email' => $this->manager->email,
            'role' => 'User',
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
