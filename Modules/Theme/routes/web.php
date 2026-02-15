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
        Route::get('themes/export/{id}', [ThemeManagerController::class, 'export'])->name('export');
        Route::get('themes/create', [ThemeManagerController::class, 'create'])->name('create');
        Route::get('themes/create-from-skeleton', [ThemeManagerController::class, 'createFromSkeletonForm'])->name('create-from-skeleton');
        Route::get('themes/create-blank', [ThemeManagerController::class, 'createBlankForm'])->name('create-blank');
        Route::post('themes/create-blank', [ThemeManagerController::class, 'storeBlank'])->name('store-blank');
        Route::post('themes/create-from-skeleton', [ThemeManagerController::class, 'storeFromSkeleton'])->name('store-from-skeleton');
        Route::get('themes/create-from-admin-skeleton', [ThemeManagerController::class, 'createFromAdminSkeletonForm'])->name('create-from-admin-skeleton');
        Route::get('themes/create-blank-admin', [ThemeManagerController::class, 'createBlankAdminForm'])->name('create-blank-admin');
        Route::post('themes/create-from-admin-skeleton', [ThemeManagerController::class, 'storeFromAdminSkeleton'])->name('store-from-admin-skeleton');
        Route::post('themes/create-blank-admin', [ThemeManagerController::class, 'storeBlankAdmin'])->name('store-blank-admin');
        Route::get('themes/duplicate/{id}', [ThemeManagerController::class, 'duplicateForm'])->name('duplicate');
        Route::post('themes/duplicate/{id}', [ThemeManagerController::class, 'storeDuplicate'])->name('store-duplicate');
        Route::get('themes/screenshot/{id}', [ThemeManagerController::class, 'uploadScreenshotForm'])->name('screenshot');
        Route::post('themes/screenshot/{id}', [ThemeManagerController::class, 'uploadScreenshot'])->name('store-screenshot');
        Route::post('themes/activate/{id}', [ThemeManagerController::class, 'activate'])->name('activate');
        Route::get('themes/customize/{id}', [ThemeManagerController::class, 'customize'])->name('customize');
        Route::delete('themes/{id}', [ThemeManagerController::class, 'destroy'])->name('destroy');
        Route::post('themes/upload', [ThemeManagerController::class, 'upload'])->name('upload');

        Route::get('themes/customizer/{theme}', [ThemeCustomizerController::class, 'storefront'])
            ->name('customizer');
        Route::put('themes/customizer/{theme}', [ThemeCustomizerController::class, 'updateStorefront'])
            ->name('customizer.update');
        Route::get('themes/admin-customizer/{theme}', [ThemeCustomizerController::class, 'adminCustomizer'])
            ->name('admin-customizer');
        Route::put('themes/admin-customizer/{theme}', [ThemeCustomizerController::class, 'updateAdminCustomizer'])
            ->name('admin-customizer.update');
        Route::get('themes/preview/{theme}', [ThemeCustomizerController::class, 'preview'])
            ->name('preview');

        Route::get('themes/{theme}/files', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'index'])
            ->name('files');
        Route::get('themes/{theme}/files/list', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'listFiles'])
            ->name('files.list');
        Route::get('themes/{theme}/files/read', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'getFile'])
            ->name('files.read');
        Route::put('themes/{theme}/files/write', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'saveFile'])
            ->name('files.write');
        Route::post('themes/{theme}/files/upload', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'uploadFile'])
            ->name('files.upload');
        Route::post('themes/{theme}/files/create', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'createFile'])
            ->name('files.create');
        Route::post('themes/{theme}/files/delete', [\Modules\Theme\App\Http\Controllers\ThemeFileManagerController::class, 'deleteFile'])
            ->name('files.delete');
    });
});
