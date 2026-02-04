<?php

use Illuminate\Support\Facades\Route;
use Modules\Customer\App\Http\Controllers\CustomerController;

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
    Route::resource('customers', CustomerController::class)->names('customer.customers');
    
    // Address management routes
    Route::post('customers/{customer}/billing-address', [CustomerController::class, 'updateBillingAddress'])
        ->name('customer.customers.billing-address');
    Route::post('customers/{customer}/shipping-address', [CustomerController::class, 'updateShippingAddress'])
        ->name('customer.customers.shipping-address');
});
