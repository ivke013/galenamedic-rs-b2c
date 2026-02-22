<?php

use Illuminate\Support\Facades\Route;
use Modules\Media\App\Http\Controllers\MediaController;

/*
|--------------------------------------------------------------------------
| Media Module Web Routes
|--------------------------------------------------------------------------
|
| Admin Media Library - WordPress-style. Routes under /admin/media.
|
*/

Route::prefix('admin/media')->middleware(['web', 'auth'])->name('media.')->group(function () {
    Route::get('/', [MediaController::class, 'index'])->name('index');
    Route::post('/upload', [MediaController::class, 'upload'])->name('upload');
    Route::post('/folders', [MediaController::class, 'storeFolder'])->name('folders.store');
    Route::patch('/folders/{id}', [MediaController::class, 'updateFolder'])->name('folders.update');
    Route::delete('/folders/{id}', [MediaController::class, 'destroyFolder'])->name('folders.destroy');
    Route::post('/bulk-destroy', [MediaController::class, 'bulkDestroy'])->name('bulk-destroy');
    Route::post('/move', [MediaController::class, 'moveToFolder'])->name('move');
    Route::patch('/{id}', [MediaController::class, 'update'])->name('update');
    Route::delete('/{id}', [MediaController::class, 'destroy'])->name('destroy');
    Route::get('/picker', [MediaController::class, 'picker'])->name('picker');
    Route::get('/{id}', [MediaController::class, 'show'])->name('show');
    Route::post('/attach', [MediaController::class, 'attach'])->name('attach');
    Route::post('/attach-bulk', [MediaController::class, 'attachBulk'])->name('attach-bulk');
});
