<?php

use App\Http\Controllers\Auth\AdminAuthenticatedSessionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin\GlobalSearchController;
use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AccountAddressController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\MyDownloadsController;
use Illuminate\Support\Facades\Route;
use Igaster\LaravelTheme\Facades\Theme;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [\Modules\Catalog\App\Http\Controllers\StorefrontHomeController::class, 'index']);

Route::get('/robots.txt', [RobotsController::class, 'index'])->name('robots');

Route::redirect('/admin', '/dashboard')->name('admin');

// Admin login – separate from customer login
Route::middleware('guest')->prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AdminAuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AdminAuthenticatedSessionController::class, 'store']);
});

Route::get('/dashboard', function () {
    // Use theme view finder - Theme package automatically looks in active theme
    // The Theme package will automatically look in the active theme's views directory
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile/my-downloads', [MyDownloadsController::class, 'index'])->name('profile.my-downloads');
});

// Account (My Account - Magento-style)
Route::middleware(['auth', 'verified'])->prefix('account')->name('account.')->group(function () {
    Route::get('/', [AccountController::class, 'dashboard'])->name('index');
    Route::get('addresses', [AccountAddressController::class, 'index'])->name('addresses.index');
    Route::match(['put', 'patch', 'post'], 'addresses', [AccountAddressController::class, 'update'])->name('addresses.update');
    Route::get('downloads', [MyDownloadsController::class, 'index'])->name('downloads.index');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/download/{token}', [DownloadController::class, 'download'])->name('download.token');

// Admin language switching
Route::middleware('auth')->group(function () {
    Route::get('/admin/language/{language}', [LanguageController::class, 'switch'])->name('admin.language.switch');
});

// Activity logs
Route::middleware('auth')->group(function () {
    Route::get('/admin/activity-logs', [ActivityLogController::class, 'index'])->name('admin.activity-logs.index');
    Route::post('/admin/activity-logs/mark-read', [ActivityLogController::class, 'markAllAsRead'])->name('admin.activity-logs.mark-read');
});

// Global search (admin toolbar)
Route::middleware('auth')->group(function () {
    Route::get('/admin/search', GlobalSearchController::class)->name('admin.search');
});

require __DIR__.'/auth.php';
