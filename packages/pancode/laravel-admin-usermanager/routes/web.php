<?php

use Illuminate\Support\Facades\Route;
use PanCode\UserManager\Http\Controllers\PermissionController;
use PanCode\UserManager\Http\Controllers\RoleController;
use PanCode\UserManager\Http\Controllers\UserController;

Route::name('admin.users.')->group(function () {
    Route::get('users', [UserController::class, 'index'])->name('index');
    Route::get('users/check-email', [UserController::class, 'checkEmail'])->name('check-email');
    Route::get('users/export', [UserController::class, 'export'])->name('export');
    Route::get('users/create', [UserController::class, 'create'])->name('create');
    Route::post('users', [UserController::class, 'store'])->name('store');
    Route::get('users/{user}', [UserController::class, 'show'])->name('show');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->name('destroy');
    Route::patch('users/{user}/restore', [UserController::class, 'restore'])->name('restore');
    Route::post('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
    Route::post('users/{user}/reset-password', [UserController::class, 'sendResetLink'])->name('reset-password');
    Route::post('users/{user}/resend-verification', [UserController::class, 'resendVerification'])->name('resend-verification');
    Route::match(['get', 'post'], 'users/{user}/impersonate', [UserController::class, 'impersonate'])->name('impersonate');
    Route::post('users/leave-impersonation', [UserController::class, 'leaveImpersonation'])->name('leave-impersonation');
    Route::post('users/{user}/two-factor/enable', [UserController::class, 'enableTwoFactor'])->name('two-factor.enable');
    Route::post('users/{user}/two-factor/disable', [UserController::class, 'disableTwoFactor'])->name('two-factor.disable');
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
