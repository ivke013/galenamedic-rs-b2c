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
use Modules\Core\App\Entities\Country;
use Modules\UserManager\App\Enums\UserStatus;
use Modules\UserManager\App\Http\Requests\AdminStoreUserRequest;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Modules\UserManager\App\Services\UserExportService;
use Modules\UserManager\App\Services\UserManagerService;
use Modules\UserManager\App\Support\Impersonation;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Kontroler za upravljanje korisnicima u admin panelu.
 *
 * - Lista korisnika sa filterima, sortiranjem i paginacijom (AJAX podrška).
 * - Kreiranje korisnika (store), brisanje (soft delete), toggle status.
 * - Reset lozinke, ponovno slanje verifikacionog emaila.
 * - Impersonacija (prijava kao drugi korisnik), 2FA uključivanje/isključivanje.
 * - Pregled korisnika (show) preusmerava na UserProfile overview.
 * Sva izmena podataka korisnika (ime, email, uloga) vrši se u UserProfile modulu.
 */
class UserController extends Controller
{
    public function __construct(
        private UserManagerService $service,
        private UserExportService $exportService,
        private RoleHierarchyService $roleHierarchy
    ) {
        // Dozvole po akcijama: pregled (index, show, export), kreiranje, izmena-akcije, brisanje
        $this->middleware('usermanager.permission:users.view')
            ->only(['index', 'show', 'export']);
        $this->middleware('usermanager.permission:users.create')
            ->only(['create', 'store', 'checkEmail']);
        $this->middleware('usermanager.permission:users.update')
            ->only(['toggleStatus', 'sendResetLink', 'resendVerification', 'impersonate', 'enableTwoFactor', 'disableTwoFactor']);
        $this->middleware('usermanager.permission:users.delete')
            ->only(['destroy', 'restore']);
    }

    /**
     * Izvoz liste korisnika u Excel, CSV ili PDF (prema parametru format).
     * Koristi filtere iz zahteva (pretraga, uloga, status, verifikacija, datumi).
     */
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
        $filename = 'users_'.now()->format('Y-m-d_His');

        $format = $request->get('format', 'excel');
        return match ($format) {
            'csv' => $this->exportService->toCsv($users, $filename),
            'pdf' => $this->exportService->toPdf($users, $filename),
            default => $this->exportService->toExcel($users, $filename),
        };
    }

    /**
     * Lista korisnika sa filterima, sortiranjem i paginacijom.
     * Za AJAX/JSON vraća samo HTML redova tabele i paginaciju; inače ceo view.
     * effectiveActor: ako je aktivan impersonation, to je originalni admin (za hijerarhiju uloga).
     */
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

            return response()->json([
                'rows' => $rowsHtml,
                'pagination_summary' => $paginationSummary,
                'pagination' => $paginationLinksHtml,
            ]);
        }

        $countries = Country::active()->sorted()->get();
        return view('usermanager::users.index', compact('users', 'roles', 'assignableRolesForCreate', 'sortColumn', 'sortDir', 'roleHierarchy', 'countries'));
    }

    /**
     * Vraća "efektivnog" aktera za provere hijerarhije: pri impersonaciji to je originalni admin, inače ulogovani korisnik.
     */
    private function getEffectiveActor(Request $request): ?User
    {
        $current = Auth::user();

        return Impersonation::getEffectiveActor($current instanceof User ? $current : null, $request);
    }

    /**
     * Proverava da li akter sme da izvrši akciju nad target korisnikom (hijerarhija uloga). 403 ako ne.
     */
    private function ensureCanActOn(User $target, ?Request $request = null): void
    {
        $request = $request ?? request();
        $actor = $this->getEffectiveActor($request);
        if (!$actor instanceof User) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
        if (!$this->roleHierarchy->canActOn($actor, $target)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
    }

    /**
     * Proverava da li akter sme da obriše target korisnika. Super Admin se ne sme obrisati.
     */
    private function ensureCanDelete(User $target, ?Request $request = null): void
    {
        $actor = $this->getEffectiveActor($request ?? request());
        if (!$this->roleHierarchy->canDeleteUser($actor, $target)) {
            abort(403, $this->roleHierarchy->isSuperAdmin($target)
                ? __('usermanager::usermanager.forbidden_super_admin_cannot_be_deleted')
                : __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
    }

    /**
     * Zapisuje admin akciju u Spatie Activity log (log name: usermanager), causedBy = akter, performedOn = target.
     */
    private function logAdminAction(string $action, User $target, array $properties = []): void
    {
        $actor = $this->getEffectiveActor(request());
        activity()
            ->causedBy($actor)
            ->performedOn($target)
            ->useLog('usermanager')
            ->withProperties(array_merge(['target_user_id' => $target->id, 'target_email' => $target->email], $properties))
            ->log($action);
    }

    /**
     * Pregled korisnika: provera da li akter sme da vidi tog korisnika, zatim preusmeravanje na UserProfile overview.
     */
    public function show(Request $request, User $user): \Illuminate\Http\RedirectResponse
    {
        $actor = $this->getEffectiveActor($request);
        if ($actor instanceof User && !$this->roleHierarchy->canViewUser($actor, $user)) {
            abort(403, __('usermanager::usermanager.forbidden_cannot_act_on_user'));
        }
        $user->load(['roles', 'latestSession']);
        return redirect()->route('admin.user-profile.overview.user', $user);
    }

    /**
     * Forma za kreiranje novog korisnika. Uloge su filtrirane po hijerarhiji (npr. Admin vidi samo Manager, User).
     */
    public function create(Request $request): View
    {
        $actor = $this->getEffectiveActor($request);
        $allRoles = Role::withoutGlobalScopes()->orderBy('name')->pluck('name', 'name')->toArray();
        $roles = $this->roleHierarchy->filterAssignableRoles($actor ?? Auth::user(), $allRoles);
        $countries = Country::active()->sorted()->get();
        return view('usermanager::users.create', compact('roles', 'countries'));
    }

    /**
     * Provera da li je email već zauzet (za AJAX validaciju u formi za dodavanje).
     */
    public function checkEmail(Request $request): JsonResponse
    {
        $email = $request->query('email', '');
        $email = is_string($email) ? trim($email) : '';

        if ($email === '') {
            return response()->json(['available' => true]);
        }

        $exists = User::where('email', $email)->exists();

        return response()->json(['available' => !$exists]);
    }

    /**
     * Kreiranje novog korisnika sa svim poljima. Lozinka se generiše nasumično; korisnik dobija reset link.
     * Za AJAX zahtev vraća JSON; inače redirect.
     */
    public function store(AdminStoreUserRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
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
        $user = User::create($data);
        if (!empty($validated['role'])) {
            $user->assignRole($validated['role']);
        }
        $this->logAdminAction('admin: created user', $user, ['email' => $user->email]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('usermanager::usermanager.user_created'),
            ], 201);
        }

        return redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.user_created'));
    }

    /**
     * Soft delete korisnika. Super Admin se ne sme obrisati.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->ensureCanDelete($user);
        $user->delete();
        $this->logAdminAction('admin: deleted user (soft)', $user);
        return redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.user_deleted'));
    }

    /**
     * Vraća soft-obrisanog korisnika (restore).
     */
    public function restore($user): RedirectResponse
    {
        $user = User::withTrashed()->findOrFail($user);
        $this->ensureCanDelete($user);
        $user->restore();
        $this->logAdminAction('admin: restored user', $user);
        return redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.user_restored'));
    }

    /**
     * Uključivanje/isključivanje naloga (toggle između Active i Disabled).
     */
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

    /**
     * Slanje linka za reset lozinke na email target korisnika (Laravel Password::sendResetLink).
     */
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

    /**
     * Ponovno slanje verifikacionog emaila korisniku (ako još nije verifikovan).
     */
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
     * Impersonacija: admin se prijavljuje kao drugi korisnik (za testiranje/ pomoć).
     * GET: prikazuje stranicu za potvrdu. POST: izvršava prijavu; originalni admin se čuva u sesiji.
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
     * Izlazak iz impersonacije i povratak na originalnog admina.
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
     * Uključivanje 2FA za target korisnika (admin akcija, bez unosa korisničke lozinke).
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
     * Isključivanje 2FA za target korisnika (admin akcija).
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

}
