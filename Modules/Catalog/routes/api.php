<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Catalog\App\Http\Controllers\Api\ScraperProductController;

/*
    |--------------------------------------------------------------------------
    | API Routes
    |--------------------------------------------------------------------------
*/

Route::middleware(['scraper.api.key'])->prefix('scraper')->name('api.scraper.')->group(function () {
    Route::post('products', [ScraperProductController::class, 'store'])->name('products.store');
});

Route::middleware(['auth:sanctum'])->prefix('v1')->name('api.')->group(function () {
    Route::get('catalog', fn (Request $request) => $request->user())->name('catalog');
});
