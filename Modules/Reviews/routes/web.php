<?php

use Illuminate\Support\Facades\Route;
use Modules\Reviews\App\Http\Controllers\Admin\InvitationController as AdminInvitationController;
use Modules\Reviews\App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use Modules\Reviews\App\Http\Controllers\Front\LeaveReviewFromInvitationController;
use Modules\Reviews\App\Http\Controllers\Front\StorefrontReviewController;

/*
|--------------------------------------------------------------------------
| Web Routes - Reviews module
|--------------------------------------------------------------------------
*/

Route::prefix('admin/reviews')
    ->middleware(['web', 'auth'])
    ->name('reviews.')
    ->group(function () {
        Route::get('/', [AdminReviewController::class, 'index'])->name('index');
        Route::get('invitations', [AdminInvitationController::class, 'index'])->name('invitations.index');
        Route::post('invitations/{invitation}/resend', [AdminInvitationController::class, 'resend'])->name('invitations.resend');
        Route::get('{review}', [AdminReviewController::class, 'show'])->name('show');
        Route::post('{review}/approve', [AdminReviewController::class, 'approve'])->name('approve');
        Route::post('{review}/reject', [AdminReviewController::class, 'reject'])->name('reject');
        Route::post('bulk-approve', [AdminReviewController::class, 'bulkApprove'])->name('bulk-approve');
        Route::post('bulk-reject', [AdminReviewController::class, 'bulkReject'])->name('bulk-reject');
    });

Route::middleware(['web'])->group(function () {
    Route::get('/review-invitation', [LeaveReviewFromInvitationController::class, 'show'])->name('reviews.leave-from-invitation');
    Route::post('/review-invitation', [LeaveReviewFromInvitationController::class, 'store']);
    Route::get('/product-reviews', [StorefrontReviewController::class, 'index'])->name('storefront.reviews.index');
    Route::post('/product-reviews', [StorefrontReviewController::class, 'store'])
        ->middleware('throttle:' . config('reviews.submit_rate_limit', '5,10'))
        ->name('storefront.reviews.store');
    Route::post('/product-reviews/{review}/vote', [StorefrontReviewController::class, 'vote'])->name('storefront.reviews.vote');
});
