<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\App\Http\Controllers\CatalogController;
use Modules\Catalog\App\Http\Controllers\ProductController;
use Modules\Catalog\App\Http\Controllers\CategoryController;
use Modules\Catalog\App\Http\Controllers\BrandController;
use Modules\Catalog\App\Http\Controllers\StorefrontBrandController;
use Modules\Catalog\App\Http\Controllers\StorefrontCategoryController;
use Modules\Catalog\App\Http\Controllers\UrlRewriteDispatcherController;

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
    Route::get('products/suggest-slug', [ProductController::class, 'suggestSlug'])->name('products.suggest-slug');
    Route::get('products/check-slug', [ProductController::class, 'checkSlug'])->name('products.check-slug');
    Route::get('products/export', [ProductController::class, 'export'])->name('products.export');
    Route::delete('products/mass-delete', [ProductController::class, 'massDelete'])->name('products.mass-delete');
    Route::patch('products/mass-update-status', [ProductController::class, 'massUpdateStatus'])->name('products.mass-update-status');
    Route::resource('products', ProductController::class)->names('products');
    Route::get('brands/suggest-slug', [BrandController::class, 'suggestSlug'])->name('brands.suggest-slug');
    Route::get('brands/check-slug', [BrandController::class, 'checkSlug'])->name('brands.check-slug');
    Route::get('brands/export', [BrandController::class, 'export'])->name('brands.export');
    Route::resource('brands', BrandController::class)->names('brands');
    Route::get('categories/tree', [CategoryController::class, 'tree'])->name('categories.tree');
    Route::get('categories/suggest-slug', [CategoryController::class, 'suggestSlug'])->name('categories.suggest-slug');
    Route::get('categories/check-slug', [CategoryController::class, 'checkSlug'])->name('categories.check-slug');
    Route::put('categories/{category}/move', [CategoryController::class, 'move'])->name('categories.move');
    Route::patch('categories/{category}/rename', [CategoryController::class, 'rename'])->name('categories.rename');
    Route::post('categories/{category}/products', [CategoryController::class, 'addProduct'])->name('categories.products.add');
    Route::post('categories/{category}/products/{product}/remove', [CategoryController::class, 'removeProduct'])->name('categories.products.remove');
    Route::put('categories/{category}/products/reorder', [CategoryController::class, 'reorderProducts'])->name('categories.products.reorder');
    Route::resource('categories', CategoryController::class)->names('categories')->except(['create', 'edit']);
});

// Storefront: brands index page (before catch-all)
Route::get('/brendovi', [StorefrontBrandController::class, 'index'])->name('storefront.brands.index');

// Storefront: Magento-style URL rewrite - catch-all (MUST be last)
// Resolves /{path} for categories, products, pages, blog, etc.
// Exclude admin/* so admin routes (settings, catalog, etc.) are matched first.
Route::get('/{path}', [UrlRewriteDispatcherController::class, 'dispatch'])
    ->where('path', '(?!admin($|/)).+')
    ->name('storefront.url');
