<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\App\Http\Controllers\CatalogController;
use Modules\Catalog\App\Http\Controllers\ProductController;
use Modules\Catalog\App\Http\Controllers\CategoryController;
use Modules\Catalog\App\Http\Controllers\StorefrontCategoryController;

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

// Storefront: category page by slug
Route::get('/category/{slug}', [StorefrontCategoryController::class, 'show'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('storefront.category');

// Admin routes: Proizvodi, Katalog (categories)
Route::prefix('admin/catalog')->middleware(['web', 'auth'])->name('catalog.')->group(function () {
    Route::resource('products', ProductController::class)->names('products');
    Route::get('categories/tree', [CategoryController::class, 'tree'])->name('categories.tree');
    Route::get('categories/check-slug', [CategoryController::class, 'checkSlug'])->name('categories.check-slug');
    Route::put('categories/{category}/move', [CategoryController::class, 'move'])->name('categories.move');
    Route::patch('categories/{category}/rename', [CategoryController::class, 'rename'])->name('categories.rename');
    Route::post('categories/{category}/products', [CategoryController::class, 'addProduct'])->name('categories.products.add');
    Route::post('categories/{category}/products/{product}/remove', [CategoryController::class, 'removeProduct'])->name('categories.products.remove');
    Route::put('categories/{category}/products/reorder', [CategoryController::class, 'reorderProducts'])->name('categories.products.reorder');
    Route::resource('categories', CategoryController::class)->names('categories')->except(['create', 'edit']);
});
