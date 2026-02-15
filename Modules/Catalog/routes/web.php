<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\App\Http\Controllers\CatalogController;
use Modules\Catalog\App\Http\Controllers\ProductController;
use Modules\Catalog\App\Http\Controllers\CategoryController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group([], function () {
    Route::resource('catalog', CatalogController::class)->names('catalog');
});

// Admin routes: Proizvodi, Katalog (categories)
Route::prefix('admin/catalog')->middleware(['web', 'auth'])->name('catalog.')->group(function () {
    Route::resource('products', ProductController::class)->names('products');
    Route::resource('categories', CategoryController::class)->names('categories');
});
