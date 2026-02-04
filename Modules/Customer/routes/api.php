<?php

use Illuminate\Support\Facades\Route;
use Modules\Customer\App\Http\Controllers\CustomerController;

/*
    |--------------------------------------------------------------------------
    | API Routes
    |--------------------------------------------------------------------------
    |
    | Here is where you can register API routes for your application. These
    | routes are loaded by the RouteServiceProvider within a group which
    | is assigned the "api" middleware group. Enjoy building your API!
    |
*/

Route::middleware(['auth:sanctum'])->prefix('v1')->name('api.customer.')->group(function () {
    Route::apiResource('customers', CustomerController::class);
    
    // Address management routes
    Route::post('customers/{customer}/billing-address', [CustomerController::class, 'updateBillingAddress'])
        ->name('customers.billing-address');
    Route::post('customers/{customer}/shipping-address', [CustomerController::class, 'updateShippingAddress'])
        ->name('customers.shipping-address');
});
