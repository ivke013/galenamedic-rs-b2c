<?php

use Illuminate\Support\Facades\Route;
use Modules\UserManager\App\Http\Controllers\PermissionController;
use Modules\UserManager\App\Http\Controllers\RoleController;
use Modules\UserManager\App\Http\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| User Manager – admin rute
|--------------------------------------------------------------------------
|
| Sve rute su pod prefiksom /admin i zahtevaju autentifikaciju (web, auth).
| Imena ruta: admin.users.*, admin.roles.*, admin.permissions.*
|
*/

Route::prefix('admin')->middleware(['web', 'auth'])->group(function () {
    // --- Korisnici: lista, izvoz, kreiranje, pregled (redirect na profil), brisanje, akcije ---
    Route::name('admin.users.')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('index');                    // Lista korisnika
        Route::get('users/check-email', [UserController::class, 'checkEmail'])->name('check-email'); // Provera email-a (AJAX)
        Route::get('users/export', [UserController::class, 'export'])->name('export');             // Izvoz Excel/CSV/PDF
        Route::get('users/create', [UserController::class, 'create'])->name('create');             // Forma za novog korisnika
        Route::post('users', [UserController::class, 'store'])->name('store');                    // Čuvanje novog korisnika
        Route::get('users/{user}', [UserController::class, 'show'])->name('show');               // Pregled → redirect na UserProfile
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('destroy');     // Soft delete
        Route::patch('users/{user}/restore', [UserController::class, 'restore'])->name('restore'); // Restore soft-deleted
        Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('users/{user}/reset-password', [UserController::class, 'sendResetLink'])->name('reset-password');
        Route::post('users/{user}/resend-verification', [UserController::class, 'resendVerification'])->name('resend-verification');
        Route::match(['get', 'post'], 'users/{user}/impersonate', [UserController::class, 'impersonate'])->name('impersonate');
        Route::post('users/leave-impersonation', [UserController::class, 'leaveImpersonation'])->name('leave-impersonation');
        Route::post('users/{user}/two-factor/enable', [UserController::class, 'enableTwoFactor'])->name('two-factor.enable');
        Route::post('users/{user}/two-factor/disable', [UserController::class, 'disableTwoFactor'])->name('two-factor.disable');
    });

    // --- Uloge (Spatie Permission): CRUD ---
    Route::name('admin.roles.')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('index');
        Route::get('roles/create', [RoleController::class, 'create'])->name('create');
        Route::post('roles', [RoleController::class, 'store'])->name('store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('edit');
        Route::match(['put', 'patch'], 'roles/{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('destroy');
    });

    // --- Dozvole (Permissions): CRUD ---
    Route::name('admin.permissions.')->group(function () {
        Route::get('permissions', [PermissionController::class, 'index'])->name('index');
        Route::get('permissions/create', [PermissionController::class, 'create'])->name('create');
        Route::post('permissions', [PermissionController::class, 'store'])->name('store');
        Route::get('permissions/{permission}/edit', [PermissionController::class, 'edit'])->name('edit');
        Route::match(['put', 'patch'], 'permissions/{permission}', [PermissionController::class, 'update'])->name('update');
        Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])->name('destroy');
    });
});
