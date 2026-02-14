<?php

use Illuminate\Support\Facades\Route;
use Modules\Theme\App\Http\Controllers\ThemeManagerController;
use Modules\Theme\App\Http\Controllers\ThemeCustomizerController;

/*
|--------------------------------------------------------------------------
| Theme Manager Routes
|--------------------------------------------------------------------------
|
| All theme manager routes are under /admin/themes with auth middleware.
|
*/

Route::prefix('admin')->middleware(['web', 'auth'])->name('admin.themes.')->group(function () {
    Route::middleware('can:themes.manage')->group(function () {
        Route::get('themes', [ThemeManagerController::class, 'index'])->name('index');
        Route::post('themes/activate/{id}', [ThemeManagerController::class, 'activate'])->name('activate');
        Route::get('themes/customize/{id}', [ThemeManagerController::class, 'customize'])->name('customize');
        Route::delete('themes/{id}', [ThemeManagerController::class, 'destroy'])->name('destroy');
        Route::post('themes/upload', [ThemeManagerController::class, 'upload'])->name('upload');

        Route::get('themes/customizer/{theme}', [ThemeCustomizerController::class, 'storefront'])
            ->name('customizer');
        Route::put('themes/customizer/{theme}', [ThemeCustomizerController::class, 'updateStorefront'])
            ->name('customizer.update');

        Route::get('themes/admin-customizer/{theme}', [ThemeCustomizerController::class, 'admin'])
            ->name('admin-customizer');
        Route::put('themes/admin-customizer/{theme}', [ThemeCustomizerController::class, 'updateAdmin'])
            ->name('admin-customizer.update');
    });
});
