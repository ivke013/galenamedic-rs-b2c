<?php

use Illuminate\Support\Facades\Route;
use Modules\Settings\App\Http\Controllers\SettingsController;
use Modules\Settings\App\Http\Controllers\LocalizationSettingsController;
use Modules\Settings\App\Http\Controllers\NotificationSettingsController;
use Modules\Settings\App\Http\Controllers\PaymentSettingsController;
use Modules\Settings\App\Http\Controllers\SEOSettingsController;
use Modules\Settings\App\Http\Controllers\ShippingSettingsController;

/*
|--------------------------------------------------------------------------
| Admin Settings Routes
|--------------------------------------------------------------------------
|
| All settings routes are under /admin/settings with auth middleware.
|
*/

Route::prefix('admin')->middleware(['web', 'auth'])->name('admin.settings.')->group(function () {
    Route::get('settings', [SettingsController::class, 'index'])
        ->middleware('canany:settings.localization.*,settings.notifications.*,settings.payments.*,settings.seo.*,settings.shipping.*,themes.manage')
        ->name('index');

    Route::middleware('can:settings.localization.*')->prefix('settings/localization')->name('localization.')->group(function () {
        Route::get('/', [LocalizationSettingsController::class, 'index'])->name('index');
        Route::put('/', [LocalizationSettingsController::class, 'update'])->name('update');
    });

    Route::middleware('can:settings.notifications.*')->prefix('settings/notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationSettingsController::class, 'index'])->name('index');
        Route::put('/', [NotificationSettingsController::class, 'update'])->name('update');
    });

    Route::middleware('can:settings.payments.*')->prefix('settings/payments')->name('payments.')->group(function () {
        Route::get('/', [PaymentSettingsController::class, 'index'])->name('index');
        Route::put('/', [PaymentSettingsController::class, 'update'])->name('update');
    });

    Route::middleware('can:settings.seo.*')->prefix('settings/seo')->name('seo.')->group(function () {
        Route::get('/', [SEOSettingsController::class, 'index'])->name('index');
        Route::put('/', [SEOSettingsController::class, 'update'])->name('update');
    });

    Route::middleware('can:settings.shipping.*')->prefix('settings/shipping')->name('shipping.')->group(function () {
        Route::get('/', [ShippingSettingsController::class, 'index'])->name('index');
        Route::put('/', [ShippingSettingsController::class, 'update'])->name('update');
    });
});
