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
        Route::get('themes/create', [ThemeManagerController::class, 'create'])->name('create');
        Route::get('themes/create-from-skeleton', [ThemeManagerController::class, 'createFromSkeletonForm'])->name('create-from-skeleton');
        Route::post('themes/create-from-skeleton', [ThemeManagerController::class, 'storeFromSkeleton'])->name('store-from-skeleton');
        Route::post('themes/activate/{id}', [ThemeManagerController::class, 'activate'])->name('activate');
        Route::get('themes/customize/{id}', [ThemeManagerController::class, 'customize'])->name('customize');
        Route::delete('themes/{id}', [ThemeManagerController::class, 'destroy'])->name('destroy');
        Route::post('themes/upload', [ThemeManagerController::class, 'upload'])->name('upload');

        Route::get('themes/customizer/{theme}', [ThemeCustomizerController::class, 'storefront'])
            ->name('customizer');
        Route::put('themes/customizer/{theme}', [ThemeCustomizerController::class, 'updateStorefront'])
            ->name('customizer.update');
    });
});
