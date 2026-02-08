<?php

use Illuminate\Support\Facades\Route;
use Modules\UserProfile\App\Http\Controllers\UserProfileController;

/*
|--------------------------------------------------------------------------
| UserProfile – admin rute
|--------------------------------------------------------------------------
|
| Prefiks: /admin, ime grupe: admin.user-profile.*
| Sve rute zahtevaju web + auth. Za pregled/izmenu drugog korisnika koristi se
| GET /user-profile/view/{user} ili view_user_id u POST zahtevima.
|
*/

Route::middleware(['web', 'auth'])->prefix('admin')->name('admin.user-profile.')->group(function () {
    // Stranice profila
    Route::get('/user-profile', [UserProfileController::class, 'overview'])->name('overview');                    // Moj profil
    Route::get('/user-profile/view/{user}', [UserProfileController::class, 'overviewForUser'])->name('overview.user'); // Profil drugog korisnika

    // AJAX: podaci za tabove Aktivnost i Bezbednost
    Route::get('/user-profile/activity', [UserProfileController::class, 'activityData'])->name('activity.data');   // Timeline aktivnosti (filter, datumi)
    Route::get('/user-profile/security-activity', [UserProfileController::class, 'securityActivityData'])->name('security-activity.data'); // Tabela bezbednosnih aktivnosti

    // Izmene profila i podešavanja (AJAX ili form submit)
    Route::post('/user-profile/profile-details', [UserProfileController::class, 'updateProfileDetails'])->name('profile-details.update'); // Ime, email, adresa, avatar, opciono uloga
    Route::post('/user-profile/notification-settings', [UserProfileController::class, 'updateNotificationSettings'])->name('notification-settings.update');
    Route::post('/user-profile/settings', [UserProfileController::class, 'updateSettings'])->name('settings.update'); // Notifikacije + privatnost zajedno
    Route::post('/user-profile/theme', [UserProfileController::class, 'updateTheme'])->name('theme.update');       // Light/dark tema
    Route::post('/user-profile/privacy-settings', [UserProfileController::class, 'updatePrivacySettings'])->name('privacy-settings.update');
    Route::post('/user-profile/role', [UserProfileController::class, 'updateRole'])->name('role.update');          // Izmena uloge (admin nad drugim korisnikom)
    Route::post('/user-profile/password', [UserProfileController::class, 'updatePassword'])->name('password.update');

    // Sesije, 2FA, verifikacija, oporavak
    Route::delete('/user-profile/sessions/{id}', [UserProfileController::class, 'revokeSession'])->name('sessions.revoke')->whereNumber('id'); // Opoziv jedne sesije
    Route::post('/user-profile/sessions/revoke-all', [UserProfileController::class, 'revokeAllSessions'])->name('sessions.revoke-all');
    Route::post('/user-profile/two-factor/enable', [UserProfileController::class, 'enableTwoFactor'])->name('two-factor.enable');
    Route::post('/user-profile/two-factor/disable', [UserProfileController::class, 'disableTwoFactor'])->name('two-factor.disable');
    Route::post('/user-profile/email-verification/resend', [UserProfileController::class, 'resendVerificationEmail'])->name('email-verification.resend');
    Route::post('/user-profile/recovery/send-password-reset', [UserProfileController::class, 'sendPasswordResetLink'])->name('recovery.send-password-reset');
    Route::post('/user-profile/recovery/backup-email', [UserProfileController::class, 'updateBackupEmail'])->name('recovery.backup-email.update');
});
