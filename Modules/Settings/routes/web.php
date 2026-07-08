<?php

use Illuminate\Support\Facades\Route;
use Modules\Cms\App\Http\Controllers\Admin\SeoController;
use Modules\Settings\App\Http\Controllers\ContactSettingsController;
use Modules\Settings\App\Http\Controllers\LocalizationSettingsController;
use Modules\Settings\App\Http\Controllers\NotificationSettingsController;
use Modules\Settings\App\Http\Controllers\PageAssignmentSettingsController;
use Modules\Settings\App\Http\Controllers\PaymentSettingsController;
use Modules\Settings\App\Http\Controllers\RedirectSettingsController;
use Modules\Settings\App\Http\Controllers\SEOSettingsController;
use Modules\Settings\App\Http\Controllers\SettingsController;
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
        ->middleware('canany:settings.localization.*,settings.notifications.*,settings.contact.*,settings.page_assignment.*,settings.payments.*,settings.seo.*,settings.shipping.*,settings.redirects.*,themes.manage,seo.sitemap.view')
        ->name('index');

    Route::middleware('can:settings.localization.*')->prefix('settings/localization')->name('localization.')->group(function () {
        Route::get('/', [LocalizationSettingsController::class, 'index'])->name('index');
        Route::put('/', [LocalizationSettingsController::class, 'update'])->name('update');
    });

    Route::middleware('can:settings.contact.*')->prefix('settings/contact')->name('contact.')->group(function () {
        Route::get('/', [ContactSettingsController::class, 'index'])->name('index');
        Route::put('/', [ContactSettingsController::class, 'update'])->name('update');
    });

    Route::middleware('can:settings.page_assignment.*')->prefix('settings/page-assignment')->name('page-assignment.')->group(function () {
        Route::get('/', [PageAssignmentSettingsController::class, 'index'])->name('index');
        Route::put('/', [PageAssignmentSettingsController::class, 'update'])->name('update');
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

    Route::middleware('can:settings.redirects.*')->prefix('settings/redirects')->name('redirects.')->group(function () {
        Route::get('/', [RedirectSettingsController::class, 'index'])->name('index');
        Route::get('create', [RedirectSettingsController::class, 'create'])->name('create');
        Route::post('/', [RedirectSettingsController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [RedirectSettingsController::class, 'edit'])->name('edit');
        Route::put('/{id}', [RedirectSettingsController::class, 'update'])->name('update');
        Route::delete('/{id}', [RedirectSettingsController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('can:seo.sitemap.view')->prefix('settings/sitemap')->name('sitemap.')->group(function () {
        Route::get('/', [SeoController::class, 'sitemapIndex'])->name('index');
        Route::post('regenerate', [SeoController::class, 'sitemapRegenerate'])->middleware('can:seo.sitemap.regenerate')->name('regenerate');
        Route::post('regenerate-ajax', [SeoController::class, 'sitemapRegenerateAjax'])->middleware('can:seo.sitemap.regenerate')->name('regenerate-ajax');
    });
});
