<?php

use Illuminate\Support\Facades\Route;
use Modules\Customer\App\Http\Controllers\Admin\CustomerController as AdminCustomerController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'auth'])->prefix('admin/customers')->name('customers.admin.')->group(function () {
    Route::get('/', [AdminCustomerController::class, 'index'])->name('index');
    Route::get('search', [AdminCustomerController::class, 'search'])->name('search');
    Route::get('create', [AdminCustomerController::class, 'create'])->name('create');
    Route::post('/', [AdminCustomerController::class, 'store'])->name('store');
    Route::post('quick-store', [AdminCustomerController::class, 'quickStore'])->name('quick-store');
    Route::get('{customer}/json', [AdminCustomerController::class, 'showJson'])->name('show.json');
    Route::get('{customer}', [AdminCustomerController::class, 'show'])->name('show');
    Route::get('{customer}/edit', [AdminCustomerController::class, 'edit'])->name('edit');
    Route::put('{customer}', [AdminCustomerController::class, 'update'])->name('update');
    Route::delete('{customer}', [AdminCustomerController::class, 'destroy'])->name('destroy');
});
