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
        Route::get('themes/thumbnail/{theme}', [ThemeManagerController::class, 'thumbnail'])->name('thumbnail');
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

        Route::get('themes/{theme}/files', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'index'])
            ->name('files');
        Route::get('themes/{theme}/files/list', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'listFiles'])
            ->name('files.list');
        Route::get('themes/{theme}/files/read', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'getFile'])
            ->name('files.read');
        Route::put('themes/{theme}/files/write', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'saveFile'])
            ->name('files.write');
        Route::post('themes/{theme}/files/create', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'createFile'])
            ->name('files.create');
        Route::post('themes/{theme}/files/delete', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'deleteFile'])
            ->name('files.delete');
    });
});
