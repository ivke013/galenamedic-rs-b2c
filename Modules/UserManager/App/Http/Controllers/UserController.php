<?php

namespace Modules\UserManager\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\UserManager\App\Services\UserManagerService;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(
        protected UserManagerService $service
    ) {}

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

        if ($request->ajax() || $request->wantsJson()) {
            $rowsHtml = view('usermanager::users.partials.table_rows', compact('users'))->render();
            $paginationHtml = $users->hasPages() ? (string) $users->links() : '';

            return response()->json([
                'rows' => $rowsHtml,
                'pagination' => $paginationHtml,
            ]);
        }

        $roles = Role::pluck('name', 'name')->toArray();

        return view('usermanager::users.index', compact('users', 'roles'));
    }
}
