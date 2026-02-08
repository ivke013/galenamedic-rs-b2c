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
    Route::get('/user-profile/view/{user}', [UserProfileController::class, 'overviewForUser'])->name('overview.user');
    Route::get('/user-profile/activity', [UserProfileController::class, 'activityData'])->name('activity.data');
    Route::get('/user-profile/security-activity', [UserProfileController::class, 'securityActivityData'])->name('security-activity.data');
    Route::post('/user-profile/profile-details', [UserProfileController::class, 'updateProfileDetails'])->name('profile-details.update');
    Route::post('/user-profile/notification-settings', [UserProfileController::class, 'updateNotificationSettings'])->name('notification-settings.update');
    Route::post('/user-profile/settings', [UserProfileController::class, 'updateSettings'])->name('settings.update');
    Route::post('/user-profile/theme', [UserProfileController::class, 'updateTheme'])->name('theme.update');
    Route::post('/user-profile/privacy-settings', [UserProfileController::class, 'updatePrivacySettings'])->name('privacy-settings.update');
    Route::post('/user-profile/role', [UserProfileController::class, 'updateRole'])->name('role.update');
    Route::post('/user-profile/password', [UserProfileController::class, 'updatePassword'])->name('password.update');
    Route::delete('/user-profile/sessions/{id}', [UserProfileController::class, 'revokeSession'])->name('sessions.revoke')->whereNumber('id');
    Route::post('/user-profile/sessions/revoke-all', [UserProfileController::class, 'revokeAllSessions'])->name('sessions.revoke-all');
    Route::post('/user-profile/two-factor/enable', [UserProfileController::class, 'enableTwoFactor'])->name('two-factor.enable');
    Route::post('/user-profile/two-factor/disable', [UserProfileController::class, 'disableTwoFactor'])->name('two-factor.disable');
    Route::post('/user-profile/email-verification/resend', [UserProfileController::class, 'resendVerificationEmail'])->name('email-verification.resend');
    Route::post('/user-profile/recovery/send-password-reset', [UserProfileController::class, 'sendPasswordResetLink'])->name('recovery.send-password-reset');
    Route::post('/user-profile/recovery/backup-email', [UserProfileController::class, 'updateBackupEmail'])->name('recovery.backup-email.update');
});
