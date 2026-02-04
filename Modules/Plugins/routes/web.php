<?php

use Illuminate\Support\Facades\Route;
use Modules\Plugins\App\Http\Controllers\PluginController;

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

Route::middleware(['auth', 'permission:plugins.view'])->prefix('admin/plugins')->name('plugins.')->group(function () {
    Route::get('/', [PluginController::class, 'index'])->name('index');
    Route::get('/{id}', [PluginController::class, 'show'])->name('show');
    Route::post('/install', [PluginController::class, 'install'])->name('install')->middleware('permission:plugins.install');
    Route::delete('/{id}/uninstall', [PluginController::class, 'uninstall'])->name('uninstall')->middleware('permission:plugins.uninstall');
    Route::post('/{id}/enable', [PluginController::class, 'enable'])->name('enable')->middleware('permission:plugins.enable');
    Route::post('/{id}/disable', [PluginController::class, 'disable'])->name('disable')->middleware('permission:plugins.disable');
    Route::post('/{id}/update', [PluginController::class, 'update'])->name('update')->middleware('permission:plugins.update');
    Route::get('/discover/available', [PluginController::class, 'discover'])->name('discover');
});
