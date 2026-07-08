<?php

namespace PanCode\UserManager\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use PanCode\UserManager\Enums\UserStatus;
use PanCode\UserManager\Http\Requests\AdminStoreUserRequest;
use PanCode\UserManager\Services\RoleHierarchyService;
use PanCode\UserManager\Services\UserExportService;
use PanCode\UserManager\Services\UserManagerService;
use PanCode\UserManager\Support\Impersonation;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function __construct(
        private UserManagerService $service,
        private UserExportService $exportService,
        private RoleHierarchyService $roleHierarchy
    ) {
        $this->middleware('usermanager.permission:users.view')->only(['index', 'show', 'export']);
        $this->middleware('usermanager.permission:users.create')->only(['create', 'store', 'checkEmail']);
        $this->middleware('usermanager.permission:users.update')->only(['toggleStatus', 'sendResetLink', 'resendVerification', 'impersonate', 'enableTwoFactor', 'disableTwoFactor']);
        $this->middleware('usermanager.permission:users.delete')->only(['destroy', 'restore']);
    }

    public function export(Request $request): Response|StreamedResponse
    {
        $filters = [
            'search' => $request->get('q'),
            'role' => $request->get('role'),
            'status' => $request->get('status'),
            'email_verification' => $request->get('email_verification'),
            'created_from' => $request->get('created_from'),
            'created_to' => $request->get('created_to'),
            'trashed' => $request->get('trashed', ''),
        ];
        $users = $this->service->export($filters);
        $filename = 'users_' . now()->format('Y-m-d_His');
        $format = $request->get('format', 'excel');
        return match ($format) {
            'csv' => $this->exportService->toCsv($users, $filename),
            'pdf' => $this->exportService->toPdf($users, $filename),
            default => $this->exportService->toExcel($users, $filename),
        };
    }

    public function index(Request $request): View|JsonResponse
    {
        $effectiveActor = $this->getEffectiveActor($request);
        $users = $this->service->paginate(
            (int) $request->get('per_page', 15),
            [
                'search' => $request->get('q'),
                'role' => $request->get('role'),
                'status' => $request->get('status'),
                'email_verification' => $request->get('email_verification'),
                'created_from' => $request->get('created_from'),
                'created_to' => $request->get('created_to'),
                'trashed' => $request->get('trashed', ''),
                'sort' => $request->get('sort'),
                'sort_dir' => $request->get('sort_dir'),
            ]
        );

        $roles = Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
        $assignableRolesForCreate = $this->roleHierarchy->filterAssignableRoles($effectiveActor ?? Auth::user(), $roles);
        $sortColumn = $request->get('sort', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');
        $roleHierarchy = $this->roleHierarchy;

        if ($request->ajax() || $request->wantsJson()) {
            $rowsHtml = view('usermanager::users.partials.table_rows', compact('users', 'roleHierarchy'))->render();
            $paginationSummary = __('usermanager::usermanager.pagination_showing', [
                'first' => $users->firstItem() ?? 0,
                'last' => $users->lastItem() ?? 0,
                'total' => $users->total(),
            ]);
            $paginationLinksHtml = $users->hasPages()
                ? (string) $users->links('usermanager::pagination.bootstrap-5-links')
                : '';
            return response()->json(['rows' => $rowsHtml, 'pagination_summary' => $paginationSummary, 'pagination' => $paginationLinksHtml]);
        }

        return view('usermanager::users.index', compact('users', 'roles', 'assignableRolesForCreate', 'sortColumn', 'sortDir', 'roleHierarchy'));
    }

    private function getEffectiveActor(Request $request)
    {
        return Impersonation::getEffectiveActor(Auth::user(), $request);
    }

    private function ensureCanActOn($target, ?Request $request = null): void
    {
        $actor = $this->getEffectiveActor($request ?? request());
        if (! $actor || ! $this->roleHierarchy->canActOn($actor, $target)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
    }

    private function ensureCanDelete($target, ?Request $request = null): void
    {
        $actor = $this->getEffectiveActor($request ?? request());
        if (! $this->roleHierarchy->canDeleteUser($actor, $target)) {
            abort(403, $this->roleHierarchy->isSuperAdmin($target)
                ? __('usermanager::usermanager.forbidden_super_admin_cannot_be_deleted')
                : __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
    }

    private function logAdminAction(string $action, $target, array $properties = []): void
    {
        $actor = $this->getEffectiveActor(request());
        $logName = config('usermanager.activity_log_name', 'usermanager');
        activity()
            ->causedBy($actor)
            ->performedOn($target)
            ->useLog($logName)
            ->withProperties(array_merge(['target_user_id' => $target->id, 'target_email' => $target->email], $properties))
            ->log($action);
    }

    public function show(Request $request, $user): RedirectResponse
    {
        $actor = $this->getEffectiveActor($request);
        if ($actor && ! $this->roleHierarchy->canViewUser($actor, $user)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
        $user->load(['roles', 'latestSession']);
        $overviewRoute = config('usermanager.user_profile_overview_route', 'admin.user-profile.overview.user');
        return redirect()->route($overviewRoute, $user);
    }

    public function create(Request $request): View
    {
        $actor = $this->getEffectiveActor($request);
        $allRoles = Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
        $roles = $this->roleHierarchy->filterAssignableRoles($actor ?? Auth::user(), $allRoles);
        return view('usermanager::users.create', compact('roles'));
    }

    public function checkEmail(Request $request): JsonResponse
    {
        $email = is_string($request->query('email', '')) ? trim($request->query('email', '')) : '';
        if ($email === '') {
            return response()->json(['available' => true]);
        }
        $userClass = config('usermanager.models.user');
        $exists = $userClass::where('email', $email)->exists();
        return response()->json(['available' => ! $exists]);
    }

    public function store(AdminStoreUserRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $userClass = config('usermanager.models.user');
        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt(\Illuminate\Support\Str::random(16)),
            'first_name' => $validated['first_name'] ?? null,
            'last_name' => $validated['last_name'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'zip_code' => $validated['zip_code'] ?? null,
            'country' => $validated['country'] ?? null,
            'contact_1' => $validated['contact_1'] ?? null,
            'contact_2' => $validated['contact_2'] ?? null,
            'website' => $validated['website'] ?? null,
            'jmbg' => $validated['jmbg'] ?? null,
            'status' => UserStatus::fromValue((int) ($validated['status'] ?? 1)),
        ];
        $user = $userClass::create($data);
        if (! empty($validated['role'])) {
            $user->assignRole($validated['role']);
        }
        $this->logAdminAction('admin: created user', $user, ['email' => $user->email]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => __('usermanager::usermanager.user_created')], 201);
        }
        return redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.user_created'));
    }

    public function destroy($user): RedirectResponse
    {
        $this->ensureCanDelete($user);
        $user->delete();
        $this->logAdminAction('admin: deleted user (soft)', $user);
        return redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.user_deleted'));
    }

    public function restore($user): RedirectResponse
    {
        $userClass = config('usermanager.models.user');
        $user = $userClass::withTrashed()->findOrFail($user);
        $this->ensureCanDelete($user);
        $user->restore();
        $this->logAdminAction('admin: restored user', $user);
        return redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.user_restored'));
    }

    public function toggleStatus(Request $request, $user): RedirectResponse|JsonResponse
    {
        $this->ensureCanActOn($user);
        $previous = $user->status;
        $user->update(['status' => $user->status === UserStatus::Active ? UserStatus::Disabled : UserStatus::Active]);
        $this->logAdminAction('admin: ' . ($user->status === UserStatus::Active ? 'enabled' : 'disabled') . ' user', $user, ['previous_status' => $previous->value ?? null]);
        return $request->expectsJson()
            ? response()->json(['success' => true])
            : redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.status_updated'));
    }

    public function sendResetLink(Request $request, $user): RedirectResponse|JsonResponse
    {
        $this->ensureCanActOn($user);
        $status = Password::sendResetLink(['email' => $user->email]);
        if ($status !== Password::RESET_LINK_SENT) {
            Log::warning('Password reset link could not be sent.', ['user_id' => $user->id, 'status' => $status]);
            $error = __('usermanager::usermanager.reset_link_failed');
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $error], 422)
                : redirect()->route('admin.users.index')->with('error', $error);
        }
        return $request->expectsJson()
            ? response()->json(['success' => true])
            : redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.reset_link_sent'));
    }

    public function resendVerification(Request $request, $user): RedirectResponse|JsonResponse
    {
        $this->ensureCanActOn($user);
        if ($user->hasVerifiedEmail()) {
            $msg = __('usermanager::usermanager.already_verified');
            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => $msg])
                : redirect()->route('admin.users.index')->with('success', $msg);
        }
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::warning('Verification email could not be sent.', ['user_id' => $user->id, 'message' => $e->getMessage()]);
            $error = __('usermanager::usermanager.verification_email_failed');
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $error], 422)
                : redirect()->route('admin.users.index')->with('error', $error);
        }
        return $request->expectsJson()
            ? response()->json(['success' => true])
            : redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.verification_email_sent'));
    }

    public function impersonate(Request $request, $user): RedirectResponse|View
    {
        $actor = Auth::user();
        if (! $actor) {
            abort(403);
        }
        if ($actor->id === $user->id) {
            return redirect()->route('admin.users.index')->with('error', __('usermanager::usermanager.impersonate_self'));
        }
        $this->ensureCanActOn($user);

        if ($request->isMethod('GET')) {
            return view('usermanager::users.impersonate-confirm', compact('user'));
        }

        $request->session()->put('impersonate:original_user_id', $actor->id);
        Auth::logout();
        Auth::login($user, true);
        $this->logAdminAction('admin: impersonated user', $user);
        return redirect()->intended(route('admin.users.index'))->with('success', __('usermanager::usermanager.impersonating', ['name' => $user->full_name ?? $user->name]));
    }

    public function leaveImpersonation(Request $request): RedirectResponse
    {
        $originalId = $request->session()->pull('impersonate:original_user_id');
        if (! $originalId) {
            return redirect()->route('admin.users.index')->with('error', __('usermanager::usermanager.not_impersonating'));
        }
        $userClass = config('usermanager.models.user');
        $originalUser = $userClass::find($originalId);
        Auth::logout();
        if ($originalUser) {
            Auth::login($originalUser, true);
            $request->session()->regenerate();
            return redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.impersonation_ended'));
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('status', __('usermanager::usermanager.impersonation_ended'));
    }

    public function enableTwoFactor(Request $request, $user): RedirectResponse|JsonResponse
    {
        $this->ensureCanActOn($user);
        $user->two_factor_confirmed_at = now();
        $user->save();
        $logName = config('usermanager.activity_log_name', 'usermanager');
        activity()->causedBy(Auth::user())->performedOn($user)->useLog($logName)
            ->withProperties(['target_user_id' => $user->id, 'ip' => $request->ip()])
            ->log('admin: enabled 2FA for user');
        $msg = __('usermanager::usermanager.two_factor_enabled');
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $msg])
            : redirect()->back()->with('success', $msg);
    }

    public function disableTwoFactor(Request $request, $user): RedirectResponse|JsonResponse
    {
        $this->ensureCanActOn($user);
        $user->two_factor_confirmed_at = null;
        $user->save();
        $logName = config('usermanager.activity_log_name', 'usermanager');
        activity()->causedBy(Auth::user())->performedOn($user)->useLog($logName)
            ->withProperties(['target_user_id' => $user->id, 'ip' => $request->ip()])
            ->log('admin: disabled 2FA for user');
        $msg = __('usermanager::usermanager.two_factor_disabled');
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $msg])
            : redirect()->back()->with('success', $msg);
    }
}
