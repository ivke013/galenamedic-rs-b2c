<?php

use App\Http\Controllers\Account\AccountAddressController;
use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AccountReviewsController;
use App\Http\Controllers\Account\AccountSearchHistoryController;
use App\Http\Controllers\Account\AccountWishlistController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin\GlobalSearchController;
use App\Http\Controllers\Auth\AdminAuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MyDownloadsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RobotsController;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Facades\Route;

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

// Theme assets FIRST: ensure /storefront/* always serves files, never hits catch-all
Route::get('/storefront/{path}', [App\Http\Controllers\ThemeAssetController::class, 'serve'])
    ->where('path', '.*')
    ->name('theme.assets')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \App\Http\Middleware\VerifyCsrfToken::class,
        \Modules\Store\App\Http\Middleware\StoreResolver::class,
        \App\Http\Middleware\SetStorefrontTheme::class,
        \App\Http\Middleware\SetAdminLanguage::class,
        \App\Http\Middleware\ShareAdminPendingQuestionsCount::class,
        \App\Http\Middleware\TrackUserSession::class,
        \App\Http\Middleware\EnsureUserCanLogin::class,
    ]);

Route::get('/', \App\Http\Controllers\Storefront\HomepageController::class);

// Storefront language switch (session + cookie, redirect back)
Route::get('/language/{locale}', [LanguageController::class, 'switchStorefront'])
    ->name('storefront.language.switch')
    ->where('locale', 'en|sr');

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

// Account email verification (auth only; unverified users see this instead of dashboard)
Route::get('account/verify-email', [EmailVerificationPromptController::class, 'showOnAccount'])
    ->middleware('auth')
    ->name('account.verify-email');

// Account (My Account - Magento-style)
Route::middleware(['auth', 'verified'])->prefix('account')->name('account.')->group(function () {
    Route::get('/', [AccountController::class, 'dashboard'])->name('index');
    Route::get('addresses', [AccountAddressController::class, 'index'])->name('addresses.index');
    Route::match(['put', 'patch', 'post'], 'addresses', [AccountAddressController::class, 'update'])->name('addresses.update');
    Route::get('downloads', [MyDownloadsController::class, 'index'])->name('downloads.index');
    Route::get('wishlist/sidebar', [AccountWishlistController::class, 'sidebar'])->name('wishlist.sidebar');
    Route::get('wishlist', [AccountWishlistController::class, 'index'])->name('wishlist.index');
    Route::post('wishlist', [AccountWishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('wishlist/{productId}', [AccountWishlistController::class, 'destroy'])->name('wishlist.destroy')->whereNumber('productId');
    Route::post('wishlist/add-to-cart', [AccountWishlistController::class, 'addToCart'])->name('wishlist.add-to-cart');
    Route::get('reviews', [AccountReviewsController::class, 'index'])->name('reviews.index');
    Route::delete('search-history', [AccountSearchHistoryController::class, 'destroy'])->name('search-history.destroy');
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
