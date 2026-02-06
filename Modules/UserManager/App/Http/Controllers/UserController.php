<?php

namespace Modules\UserManager\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Modules\UserManager\App\Enums\UserStatus;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\UserManagerService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function __construct(
        private UserManagerService $service
    ) {}

    public function export(Request $request): Response|StreamedResponse
    {
        $filters = [
            'search' => $request->get('q'),
            'role' => $request->get('role'),
            'two_step' => $request->get('two_step'),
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
                'two_step' => $request->get('two_step'),
            ]
        );

        $roles = Role::pluck('name', 'name')->toArray();

        if ($request->ajax() || $request->wantsJson()) {
            $rowsHtml = view('usermanager::users.partials.table_rows', compact('users'))->render();
            $paginationHtml = $users->hasPages() ? (string) $users->links() : '';

            return response()->json([
                'rows' => $rowsHtml,
                'pagination' => $paginationHtml,
            ]);
        }

        return view('usermanager::users.index', compact('users', 'roles'));
    }

    public function show(User $user): View
    {
        $user->load(['roles', 'latestSession']);
        return view('usermanager::users.show', compact('user'));
    }

    public function edit(User $user): View|RedirectResponse
    {
        $user->load(['roles']);
        $roles = Role::pluck('name', 'name')->toArray();
        return view('usermanager::users.edit', compact('user', 'roles'));
    }

    public function create(): View
    {
        $roles = Role::pluck('name', 'name')->toArray();
        return view('usermanager::users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
        ]);
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt(\Illuminate\Support\Str::random(16)),
        ]);
        if (!empty($validated['role'])) {
            $user->assignRole($validated['role']);
        }
        return redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.user_created'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,' . $user->id],
            'status' => ['nullable', 'integer', 'in:1,2,3'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
        ]);
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'status' => $validated['status'] ?? $user->status->value,
        ]);
        if (array_key_exists('role', $validated)) {
            $user->syncRoles($validated['role'] ? [$validated['role']] : []);
        }
        return redirect()->route('admin.users.show', $user)->with('success', __('usermanager::usermanager.user_updated'));
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();
        return redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.user_deleted'));
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $user->update(['status' => $user->status === UserStatus::Active ? UserStatus::Disabled : UserStatus::Active]);
        return $request->expectsJson()
            ? response()->json(['success' => true])
            : redirect()->route('admin.users.index')->with('success', __('usermanager::usermanager.status_updated'));
    }

    public function sendResetLink(Request $request, User $user): RedirectResponse|JsonResponse
    {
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

    public function bulkToggleStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'string'],
            'action' => ['required', 'in:disable,enable'],
        ]);

        $status = $validated['action'] === 'disable' ? UserStatus::Disabled : UserStatus::Active;
        User::whereIn('id', $validated['ids'])->update(['status' => $status]);

        return response()->json(['success' => true]);
    }

    public function bulkAssignRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'string'],
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        $users = User::whereIn('id', $validated['ids'])->get();
        $role = Role::findByName($validated['role']);

        foreach ($users as $user) {
            $user->syncRoles([$role]);
        }

        return response()->json(['success' => true]);
    }

    public function bulkResendVerification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'string'],
        ]);

        $users = User::whereIn('id', $validated['ids'])->get();
        $sent = 0;

        foreach ($users as $user) {
            if (!$user->hasVerifiedEmail()) {
                try {
                    $user->sendEmailVerificationNotification();
                    $sent++;
                } catch (\Throwable $e) {
                    Log::warning('Bulk verification email failed.', ['user_id' => $user->id, 'message' => $e->getMessage()]);
                }
            }
        }

        return response()->json(['success' => true, 'sent' => $sent]);
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'string'],
        ]);

        User::whereIn('id', $validated['ids'])->delete();
        return response()->json(['success' => true]);
    }
}
