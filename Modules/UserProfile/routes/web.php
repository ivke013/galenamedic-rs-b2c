<?php

use Illuminate\Support\Facades\Route;
use Modules\UserProfile\App\Http\Controllers\UserProfileController;

/*
|--------------------------------------------------------------------------
| UserProfile Web Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'auth'])->prefix('admin')->name('admin.user-profile.')->group(function () {
    Route::get('/user-profile', [UserProfileController::class, 'overview'])->name('overview');
});
