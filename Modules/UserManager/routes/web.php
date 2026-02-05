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
});
