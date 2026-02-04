<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\Plugins\App\Http\Controllers\PluginController;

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

Route::middleware(['auth:sanctum', 'permission:plugins.view'])->prefix('v1/plugins')->name('api.plugins.')->group(function () {
    Route::get('/', [PluginController::class, 'index'])->name('index');
    Route::get('/{id}', [PluginController::class, 'show'])->name('show');
    Route::post('/install', [PluginController::class, 'install'])->name('install')->middleware('permission:plugins.install');
    Route::delete('/{id}/uninstall', [PluginController::class, 'uninstall'])->name('uninstall')->middleware('permission:plugins.uninstall');
    Route::post('/{id}/enable', [PluginController::class, 'enable'])->name('enable')->middleware('permission:plugins.enable');
    Route::post('/{id}/disable', [PluginController::class, 'disable'])->name('disable')->middleware('permission:plugins.disable');
    Route::post('/{id}/update', [PluginController::class, 'update'])->name('update')->middleware('permission:plugins.update');
    Route::get('/discover/available', [PluginController::class, 'discover'])->name('discover');
});
