<?php

use App\Http\Controllers\Api\Storefront\AuthController;
use App\Http\Controllers\Api\Storefront\BrandController;
use App\Http\Controllers\Api\Storefront\CartController;
use App\Http\Controllers\Api\Storefront\CategoryController;
use App\Http\Controllers\Api\Storefront\HomeController;
use App\Http\Controllers\Api\Storefront\MenuController;
use App\Http\Controllers\Api\Storefront\ProductController;
use App\Http\Controllers\Api\Storefront\SearchController;
use App\Http\Controllers\Api\Storefront\StoreController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront API Routes (for Vue/SPA frontend)
|--------------------------------------------------------------------------
|
| Public API for storefront: store, menus, categories, products, cart, auth.
| Uses api.store.resolve middleware to set currentStore from host or X-Store-Id.
|
*/

$prefix = 'storefront/v1';
$middleware = ['api', 'api.store.resolve'];

Route::prefix($prefix)->middleware($middleware)->group(function () {
    // Public endpoints (no auth)
    Route::get('/store', [StoreController::class, 'show'])->name('api.storefront.store');
    Route::get('/menus/{location}', [MenuController::class, 'show'])->name('api.storefront.menus');
    Route::get('/home', [HomeController::class, 'index'])->name('api.storefront.home');
    Route::get('/categories', [CategoryController::class, 'index'])->name('api.storefront.categories');
    Route::get('/categories/{id}', [CategoryController::class, 'show'])->name('api.storefront.categories.show');
    Route::get('/products/search', [SearchController::class, 'index'])->name('api.storefront.search');
    Route::get('/products/{id}', [ProductController::class, 'show'])->name('api.storefront.products.show');
    Route::get('/brands', [BrandController::class, 'index'])->name('api.storefront.brands');
    Route::get('/brands/{id}', [BrandController::class, 'show'])->name('api.storefront.brands.show');

    // Auth (guest)
    Route::post('/login', [AuthController::class, 'login'])->name('api.storefront.login');
    Route::post('/register', [AuthController::class, 'register'])->name('api.storefront.register');

    // Cart (guest - uses X-Cart-Token header)
    Route::get('/cart', [CartController::class, 'index'])->name('api.storefront.cart');
    Route::post('/cart', [CartController::class, 'store'])->name('api.storefront.cart.store');
    Route::put('/cart/{productId}', [CartController::class, 'update'])->name('api.storefront.cart.update');
    Route::delete('/cart/{productId}', [CartController::class, 'destroy'])->name('api.storefront.cart.destroy');
    Route::post('/cart/clear', [CartController::class, 'clear'])->name('api.storefront.cart.clear');

    // Auth required
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.storefront.logout');
        Route::get('/user', [AuthController::class, 'user'])->name('api.storefront.user');
    });
});
