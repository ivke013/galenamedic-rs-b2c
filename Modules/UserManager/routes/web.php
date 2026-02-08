<?php

use Illuminate\Support\Facades\Route;
use Modules\UserManager\App\Http\Controllers\PermissionController;
use Modules\UserManager\App\Http\Controllers\RoleController;
use Modules\UserManager\App\Http\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| Admin User Manager Routes
|--------------------------------------------------------------------------
|
| All user manager routes under /admin with auth middleware.
|
*/

Route::prefix('admin')->middleware(['web', 'auth'])->group(function () {
    Route::name('admin.users.')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('index');
        Route::get('users/export', [UserController::class, 'export'])->name('export');
        Route::get('users/create', [UserController::class, 'create'])->name('create');
        Route::post('users', [UserController::class, 'store'])->name('store');
        Route::get('users/{user}', [UserController::class, 'show'])->name('show');
        Route::get('users/{user}/activity', [UserController::class, 'activity'])->name('activity');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update'])->name('update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('destroy');
        Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('users/{user}/reset-password', [UserController::class, 'sendResetLink'])->name('reset-password');
        Route::post('users/{user}/resend-verification', [UserController::class, 'resendVerification'])->name('resend-verification');
        Route::match(['get', 'post'], 'users/{user}/impersonate', [UserController::class, 'impersonate'])->name('impersonate');
        Route::post('users/leave-impersonation', [UserController::class, 'leaveImpersonation'])->name('leave-impersonation');
        Route::post('users/{user}/two-factor/enable', [UserController::class, 'enableTwoFactor'])->name('two-factor.enable');
        Route::post('users/{user}/two-factor/disable', [UserController::class, 'disableTwoFactor'])->name('two-factor.disable');
        Route::post('users/bulk-destroy', [UserController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::post('users/bulk-toggle-status', [UserController::class, 'bulkToggleStatus'])->name('bulk-toggle-status');
        Route::post('users/bulk-assign-role', [UserController::class, 'bulkAssignRole'])->name('bulk-assign-role');
        Route::post('users/bulk-resend-verification', [UserController::class, 'bulkResendVerification'])->name('bulk-resend-verification');
    });

    Route::name('admin.roles.')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('index');
        Route::get('roles/create', [RoleController::class, 'create'])->name('create');
        Route::post('roles', [RoleController::class, 'store'])->name('store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('edit');
        Route::match(['put', 'patch'], 'roles/{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('destroy');
    });

    Route::name('admin.permissions.')->group(function () {
        Route::get('permissions', [PermissionController::class, 'index'])->name('index');
        Route::get('permissions/create', [PermissionController::class, 'create'])->name('create');
        Route::post('permissions', [PermissionController::class, 'store'])->name('store');
        Route::get('permissions/{permission}/edit', [PermissionController::class, 'edit'])->name('edit');
        Route::match(['put', 'patch'], 'permissions/{permission}', [PermissionController::class, 'update'])->name('update');
        Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])->name('destroy');
    });
});
