<?php

namespace Modules\UserManager\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Modules\UserManager\App\Enums\UserStatus;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Modules\UserManager\App\Services\UserManagerService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function __construct(
        private UserManagerService $service,
        private RoleHierarchyService $roleHierarchy
    ) {
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user instanceof User && $this->roleHierarchy->isSuperAdmin($user)) {
                return $next($request);
            }
            if (!Auth::user()?->can('users.view')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['index', 'show', 'activity', 'export']);
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user instanceof User && $this->roleHierarchy->isSuperAdmin($user)) {
                return $next($request);
            }
            if (!Auth::user()?->can('users.create')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['create', 'store']);
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user instanceof User && $this->roleHierarchy->isSuperAdmin($user)) {
                return $next($request);
            }
            if (!Auth::user()?->can('users.update')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['edit', 'update', 'toggleStatus', 'sendResetLink', 'resendVerification', 'impersonate', 'enableTwoFactor', 'disableTwoFactor']);
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user instanceof User && $this->roleHierarchy->isSuperAdmin($user)) {
                return $next($request);
            }
            if (!Auth::user()?->can('users.delete')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['destroy']);
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user instanceof User && $this->roleHierarchy->isSuperAdmin($user)) {
                return $next($request);
            }
            if (!Auth::user()?->can('users.update')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['bulkToggleStatus', 'bulkAssignRole', 'bulkResendVerification']);
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user instanceof User && $this->roleHierarchy->isSuperAdmin($user)) {
                return $next($request);
            }
            if (!Auth::user()?->can('users.delete')) {
                abort(403, __('This action is unauthorized.'));
            }
            return $next($request);
        })->only(['bulkDestroy']);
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
        ];
        $users = $this->service->export($filters);
        $filename = 'users_' . now()->format('Y-m-d_His');

        $format = $request->get('format', 'excel');
        return match ($format) {
            'csv' => $this->exportCsv($users, $filename),
            'pdf' => $this->exportPdf($users, $filename),
            default => $this->exportExcel($users, $filename),
        };
    }

    private function exportCsv($users, string $filename): StreamedResponse
    {
        $filename .= '.csv';
        return new StreamedResponse(function () use ($users) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM
            fputcsv($out, [
                __('usermanager::usermanager.user'),
                __('usermanager::usermanager.email'),
                __('usermanager::usermanager.role'),
                __('usermanager::usermanager.two_step'),
                __('usermanager::usermanager.joined_date'),
                __('usermanager::usermanager.address'),
                __('usermanager::usermanager.zip_code'),
                __('usermanager::usermanager.city'),
                __('usermanager::usermanager.country'),
                __('usermanager::usermanager.verified'),
            ]);
            foreach ($users as $user) {
                fputcsv($out, [
                    $user->full_name,
                    $user->email,
                    $user->roles->pluck('name')->implode(', '),
                    $user->hasTwoFactorEnabled() ? __('usermanager::usermanager.enabled') : '-',
                    $user->created_at?->format('Y-m-d H:i'),
                    $user->address ?? '',
                    $user->zip_code ?? '',
                    $user->city ?? '',
                    $user->country ?? '',
                    $user->hasVerifiedEmail() ? __('usermanager::usermanager.enabled') : '-',
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function exportExcel($users, string $filename): Response
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('usermanager::usermanager.users_list'));

        $headers = [
            __('usermanager::usermanager.user'),
            __('usermanager::usermanager.email'),
            __('usermanager::usermanager.role'),
            __('usermanager::usermanager.two_step'),
            __('usermanager::usermanager.joined_date'),
            __('usermanager::usermanager.address'),
            __('usermanager::usermanager.zip_code'),
            __('usermanager::usermanager.city'),
            __('usermanager::usermanager.country'),
            __('usermanager::usermanager.verified'),
        ];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($users as $user) {
            $sheet->fromArray([
                $user->full_name,
                $user->email,
                $user->roles->pluck('name')->implode(', '),
                $user->hasTwoFactorEnabled() ? __('usermanager::usermanager.enabled') : '-',
                $user->created_at?->format('Y-m-d H:i'),
                $user->address ?? '',
                $user->zip_code ?? '',
                $user->city ?? '',
                $user->country ?? '',
                $user->hasVerifiedEmail() ? __('usermanager::usermanager.enabled') : '-',
            ], null, 'A' . $row);
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'users_export_');
        $writer->save($tempFile);

        $filename .= '.xlsx';

        return response()->download($tempFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function exportPdf($users, string $filename): \Illuminate\Http\Response
    {
        $appName = config('app.name');
        $title = __('usermanager::usermanager.users_list');
        $date = now()->format('d.m.Y H:i');
        $header = '<div style="margin-bottom:20px;padding-bottom:15px;border-bottom:2px solid #333;">
            <p style="margin:0 0 8px 0;font-size:12px;color:#888;font-weight:bold;">' . e($appName) . '</p>
            <h1 style="margin:0 0 5px 0;font-size:18px;">' . e($title) . '</h1>
            <p style="margin:0;font-size:11px;color:#666;">' . e($date) . '</p>
        </div>';
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            table{border-collapse:collapse;width:100%;font-size:11px;}
            th,td{border:1px solid #ddd;padding:6px;text-align:left;}
            th{background:#f5f5f5;font-weight:bold;}
        </style></head><body>' . $header . $this->buildExportTable($users) . '</body></html>';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html);

        return $pdf->download($filename . '.pdf');
    }

    private function buildExportTable($users): string
    {
        $rows = '<tr><th>' . __('usermanager::usermanager.user') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.email') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.role') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.two_step') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.joined_date') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.address') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.zip_code') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.city') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.country') . '</th>';
        $rows .= '<th>' . __('usermanager::usermanager.verified') . '</th></tr>';

        foreach ($users as $user) {
            $rows .= '<tr>';
            $rows .= '<td>' . e($user->full_name) . '</td>';
            $rows .= '<td>' . e($user->email) . '</td>';
            $rows .= '<td>' . e($user->roles->pluck('name')->implode(', ')) . '</td>';
            $rows .= '<td>' . ($user->hasTwoFactorEnabled() ? __('usermanager::usermanager.enabled') : '-') . '</td>';
            $rows .= '<td>' . e($user->created_at?->format('Y-m-d H:i')) . '</td>';
            $rows .= '<td>' . e($user->address ?? '') . '</td>';
            $rows .= '<td>' . e($user->zip_code ?? '') . '</td>';
            $rows .= '<td>' . e($user->city ?? '') . '</td>';
            $rows .= '<td>' . e($user->country ?? '') . '</td>';
            $rows .= '<td>' . ($user->hasVerifiedEmail() ? __('usermanager::usermanager.enabled') : '-') . '</td>';
            $rows .= '</tr>';
        }

        return '<table>' . $rows . '</table>';
    }

    public function index(Request $request): View|JsonResponse
    {
        $users = $this->service->paginate(
            (int) $request->get('per_page', 15),
            [
                'search' => $request->get('q'),
                'role' => $request->get('role'),
                'status' => $request->get('status'),
                'email_verification' => $request->get('email_verification'),
                'created_from' => $request->get('created_from'),
                'created_to' => $request->get('created_to'),
                'sort' => $request->get('sort'),
                'sort_dir' => $request->get('sort_dir'),
            ]
        );

        $roles = Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
        $assignableRolesForCreate = $this->roleHierarchy->filterAssignableRoles(Auth::user(), $roles);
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

            return response()->json([
                'rows' => $rowsHtml,
                'pagination_summary' => $paginationSummary,
                'pagination' => $paginationLinksHtml,
            ]);
        }

        return view('usermanager::users.index', compact('users', 'roles', 'assignableRolesForCreate', 'sortColumn', 'sortDir', 'roleHierarchy'));
    }

    private function ensureCanActOn(User $target): void
    {
        $actor = Auth::user();
        if (!$actor instanceof User) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
        if (!$this->roleHierarchy->canActOn($actor, $target)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
    }

    private function ensureCanDelete(User $target): void
    {
        if (!$this->roleHierarchy->canDeleteUser(Auth::user(), $target)) {
            abort(403, $this->roleHierarchy->isSuperAdmin($target)
                ? __('usermanager::usermanager.forbidden_super_admin_cannot_be_deleted')
                : __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
    }

    private function logAdminAction(string $action, User $target, array $properties = []): void
    {
        activity()
            ->causedBy(Auth::user())
            ->performedOn($target)
            ->useLog('usermanager')
            ->withProperties(array_merge(['target_user_id' => $target->id, 'target_email' => $target->email], $properties))
            ->log($action);
    }

    public function show(User $user): \Illuminate\Http\RedirectResponse
    {
        $actor = Auth::user();
        if ($actor instanceof User && !$this->roleHierarchy->canViewUser($actor, $user)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
        $user->load(['roles', 'latestSession']);
        return redirect()->route('admin.user-profile.overview.user', $user);
    }

    public function activity(User $user): View
    {
        $actor = Auth::user();
        if ($actor instanceof User && !$this->roleHierarchy->canViewUser($actor, $user)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
        $activities = Activity::query()
            ->where('causer_id', $user->getKey())
            ->where('causer_type', $user->getMorphClass())
            ->latest()
            ->paginate(20);

        return view('usermanager::users.activity', compact('user', 'activities'));
    }

    public function edit(User $user): View|RedirectResponse
    {
        $this->ensureCanActOn($user);
        $user->load(['roles']);
        $allRoles = Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
        $roles = $this->roleHierarchy->filterAssignableRoles(Auth::user(), $allRoles);
        foreach ($user->roles->pluck('name') as $name) {
            if (! isset($roles[$name])) {
                $roles[$name] = $name;
            }
        }
        return view('usermanager::users.edit', compact('user', 'roles'));
    }

    public function create(): View
    {
        $allRoles = Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
        $roles = $this->roleHierarchy->filterAssignableRoles(Auth::user(), $allRoles);
        return view('usermanager::users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $allRoles = Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
        $assignable = $this->roleHierarchy->filterAssignableRoles(Auth::user(), $allRoles);
        $roleRule = empty($assignable) ? ['nullable', 'string'] : ['nullable', 'string', 'in:' . implode(',', array_keys($assignable))];
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => $roleRule,
        ]);
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt(\Illuminate\Support\Str::random(16)),
        ]);
        if (!empty($validated['role'])) {
            $user->assignRole($validated['role']);
        }
        $this->logAdminAction('admin: created user', $user, ['email' => $user->email]);
        return redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.user_created'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureCanActOn($user);
        $allRoles = Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
        $assignable = $this->roleHierarchy->filterAssignableRoles(Auth::user(), $allRoles);
        $roleRule = empty($assignable) ? ['nullable', 'string'] : ['nullable', 'string', 'in:' . implode(',', array_keys($assignable))];
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,' . $user->id],
            'status' => ['nullable', 'integer', 'in:1,2,3'],
            'role' => $roleRule,
        ]);
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'status' => $validated['status'] ?? $user->status->value,
        ]);
        if (array_key_exists('role', $validated)) {
            $user->syncRoles($validated['role'] ? [$validated['role']] : []);
        }
        $this->logAdminAction('admin: updated user', $user);
        return redirect()->route('admin.users.show', $user)->with('success', __('usermanager::usermanager.user_updated'));
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ensureCanDelete($user);
        $user->delete();
        $this->logAdminAction('admin: deleted user (soft)', $user);
        return redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.user_deleted'));
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $this->ensureCanActOn($user);
        $previous = $user->status;
        $user->update(['status' => $user->status === UserStatus::Active ? UserStatus::Disabled : UserStatus::Active]);
        $this->logAdminAction('admin: ' . ($user->status === UserStatus::Active ? 'enabled' : 'disabled') . ' user', $user, ['previous_status' => $previous->value]);
        return $request->expectsJson()
            ? response()->json(['success' => true])
            : redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.status_updated'));
    }

    public function sendResetLink(Request $request, User $user): RedirectResponse|JsonResponse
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

    public function resendVerification(Request $request, User $user): RedirectResponse|JsonResponse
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

    /**
     * Impersonate target user (admin logs in as them). Bypasses 2FA. Original admin stored in session.
     * GET: shows confirmation page. POST: performs impersonation.
     */
    public function impersonate(Request $request, User $user): RedirectResponse|View
    {
        $actor = Auth::user();
        if (!$actor instanceof User) {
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

        return redirect()->intended(route('admin.users.index'))->with('success', __('usermanager::usermanager.impersonating', ['name' => $user->full_name]));
    }

    /**
     * Leave impersonation and log back as original admin.
     */
    public function leaveImpersonation(Request $request): RedirectResponse
    {
        $originalId = $request->session()->pull('impersonate:original_user_id');
        if (!$originalId) {
            return redirect()->route('admin.users.index')->with('error', __('usermanager::usermanager.not_impersonating'));
        }

        $originalUser = User::find($originalId);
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

    /**
     * Enable 2FA for target user (admin action, bypasses user's password).
     */
    public function enableTwoFactor(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $this->ensureCanActOn($user);
        $user->two_factor_confirmed_at = now();
        $user->save();

        activity()
            ->causedBy(Auth::user())
            ->performedOn($user)
            ->useLog('usermanager')
            ->withProperties(['target_user_id' => $user->id, 'ip' => $request->ip()])
            ->log('admin: enabled 2FA for user');

        $msg = __('usermanager::usermanager.two_factor_enabled');
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $msg])
            : redirect()->back()->with('success', $msg);
    }

    /**
     * Disable 2FA for target user (admin action).
     */
    public function disableTwoFactor(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $this->ensureCanActOn($user);
        $user->two_factor_confirmed_at = null;
        $user->save();

        activity()
            ->causedBy(Auth::user())
            ->performedOn($user)
            ->useLog('usermanager')
            ->withProperties(['target_user_id' => $user->id, 'ip' => $request->ip()])
            ->log('admin: disabled 2FA for user');

        $msg = __('usermanager::usermanager.two_factor_disabled');
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $msg])
            : redirect()->back()->with('success', $msg);
    }

    public function bulkDestroy(Request $request): RedirectResponse|JsonResponse
    {
        $ids = $request->input('ids', []);
        $ids = is_array($ids) ? array_filter(array_map('intval', $ids)) : [];
        $actor = Auth::user();
        if (!$actor instanceof User) {
            abort(403);
        }

        $count = 0;
        foreach (User::whereIn('id', $ids)->get() as $user) {
            if ($this->roleHierarchy->canDeleteUser($actor, $user)) {
                $user->delete();
                $this->logAdminAction('admin: bulk deleted user', $user);
                $count++;
            }
        }

        $msg = __('usermanager::usermanager.bulk_success');
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $msg, 'count' => $count])
            : redirect()->route('admin.users.index')->with('success', $msg);
    }

    public function bulkToggleStatus(Request $request): RedirectResponse|JsonResponse
    {
        $ids = $request->input('ids', []);
        $ids = is_array($ids) ? array_filter(array_map('intval', $ids)) : [];
        $enable = (bool) $request->input('enable', false);
        $actor = Auth::user();
        if (!$actor instanceof User) {
            abort(403);
        }

        $count = 0;
        $newStatus = $enable ? UserStatus::Active : UserStatus::Disabled;
        foreach (User::whereIn('id', $ids)->get() as $user) {
            if ($this->roleHierarchy->canActOn($actor, $user)) {
                $previous = $user->status;
                $user->update(['status' => $newStatus]);
                $this->logAdminAction('admin: bulk ' . ($enable ? 'enabled' : 'disabled') . ' user', $user, ['previous_status' => $previous->value]);
                $count++;
            }
        }

        $msg = __('usermanager::usermanager.bulk_success');
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $msg, 'count' => $count])
            : redirect()->route('admin.users.index')->with('success', $msg);
    }

    public function bulkAssignRole(Request $request): RedirectResponse|JsonResponse
    {
        $ids = $request->input('ids', []);
        $ids = is_array($ids) ? array_filter(array_map('intval', $ids)) : [];
        $roleName = $request->input('role', '');
        $actor = Auth::user();
        if (!$actor instanceof User) {
            abort(403);
        }

        $allRoles = Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
        $assignable = $this->roleHierarchy->filterAssignableRoles($actor, $allRoles);
        if (empty($roleName) || !isset($assignable[$roleName])) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => __('Validation failed.')], 422)
                : redirect()->route('admin.users.index')->with('error', __('Validation failed.'));
        }

        $count = 0;
        foreach (User::whereIn('id', $ids)->get() as $user) {
            if ($this->roleHierarchy->canActOn($actor, $user)) {
                $user->syncRoles([$roleName]);
                $this->logAdminAction('admin: bulk assigned role ' . $roleName, $user);
                $count++;
            }
        }

        $msg = __('usermanager::usermanager.bulk_success');
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $msg, 'count' => $count])
            : redirect()->route('admin.users.index')->with('success', $msg);
    }

    public function bulkResendVerification(Request $request): RedirectResponse|JsonResponse
    {
        $ids = $request->input('ids', []);
        $ids = is_array($ids) ? array_filter(array_map('intval', $ids)) : [];
        $actor = Auth::user();
        if (!$actor instanceof User) {
            abort(403);
        }

        $count = 0;
        foreach (User::whereIn('id', $ids)->whereNull('email_verified_at')->get() as $user) {
            if ($this->roleHierarchy->canActOn($actor, $user)) {
                try {
                    $user->sendEmailVerificationNotification();
                    $this->logAdminAction('admin: bulk resend verification', $user);
                    $count++;
                } catch (\Throwable $e) {
                    Log::warning('Bulk verification email failed.', ['user_id' => $user->id]);
                }
            }
        }

        $msg = __('usermanager::usermanager.bulk_resend_sent', ['count' => $count]);
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $msg, 'count' => $count])
            : redirect()->route('admin.users.index')->with('success', $msg);
    }

}
