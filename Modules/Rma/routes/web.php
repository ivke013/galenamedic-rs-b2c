<?php

use Illuminate\Support\Facades\Route;
use Modules\Rma\App\Http\Controllers\Admin\RmaController;

Route::get('/', [RmaController::class, 'index'])->name('index');
Route::get('create', [RmaController::class, 'create'])->name('create');
Route::post('/', [RmaController::class, 'store'])->name('store');
Route::get('{rma}', [RmaController::class, 'show'])->name('show');
Route::post('{rma}/approve', [RmaController::class, 'approve'])->name('approve');
Route::post('{rma}/reject', [RmaController::class, 'reject'])->name('reject');
Route::post('{rma}/mark-received', [RmaController::class, 'markReceived'])->name('mark-received');
