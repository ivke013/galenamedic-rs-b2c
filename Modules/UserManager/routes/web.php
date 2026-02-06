<?php

use Illuminate\Support\Facades\Route;
use Modules\UserManager\App\Http\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| Admin User Manager Routes
|--------------------------------------------------------------------------
|
| All user manager routes under /admin/users with auth middleware.
|
*/

Route::prefix('admin')->middleware(['web', 'auth'])->name('admin.users.')->group(function () {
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
});
