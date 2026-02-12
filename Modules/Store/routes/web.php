<?php

use Illuminate\Support\Facades\Route;
use Modules\Store\App\Http\Controllers\StoreController;

/*
|--------------------------------------------------------------------------
| Store Module – admin routes (multi-store management)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->middleware(['web', 'auth'])->group(function () {
    Route::name('admin.stores.')->group(function () {
        Route::get('stores', [StoreController::class, 'index'])->name('index');
        Route::get('stores/create', [StoreController::class, 'create'])->name('create');
        Route::post('stores', [StoreController::class, 'store'])->name('store');
        Route::get('stores/{store}', [StoreController::class, 'edit'])->name('edit');
        Route::match(['put', 'patch'], 'stores/{store}', [StoreController::class, 'update'])->name('update');
        Route::delete('stores/{store}', [StoreController::class, 'destroy'])->name('destroy');
    });
});
