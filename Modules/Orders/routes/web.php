<?php

use Illuminate\Support\Facades\Route;
use Modules\Orders\App\Http\Controllers\Admin\CreditMemoController as AdminCreditMemoController;
use Modules\Orders\App\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use Modules\Orders\App\Http\Controllers\Admin\OrderController as AdminOrderController;
use Modules\Orders\App\Http\Controllers\Admin\ShipmentController as AdminShipmentController;
use Modules\Orders\App\Http\Controllers\Front\AccountOrderController;
use Modules\Orders\App\Http\Controllers\OrdersController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'auth'])->prefix('admin/orders')->name('orders.admin.')->group(function () {
    Route::get('/', [AdminOrderController::class, 'index'])->name('index');
    Route::get('create', [AdminOrderController::class, 'create'])->name('create');
    Route::post('/', [AdminOrderController::class, 'store'])->name('store');
    Route::post('bulk-cancel', [AdminOrderController::class, 'bulkCancel'])->name('bulk-cancel');
    Route::post('bulk-hold', [AdminOrderController::class, 'bulkHold'])->name('bulk-hold');
    Route::post('bulk-unhold', [AdminOrderController::class, 'bulkUnhold'])->name('bulk-unhold');
    Route::post('bulk-mark-paid', [AdminOrderController::class, 'bulkMarkAsPaid'])->name('bulk-mark-paid');
    Route::post('bulk-export', [AdminOrderController::class, 'bulkExport'])->name('bulk-export');
    Route::post('bulk-move-archive', [AdminOrderController::class, 'bulkMoveToArchive'])->name('bulk-move-archive');
    Route::post('bulk-print/{type}', [AdminOrderController::class, 'bulkPrint'])->name('bulk-print');
    Route::get('invoices', [AdminInvoiceController::class, 'index'])->name('invoices.index');
    Route::get('credit-memos', [AdminCreditMemoController::class, 'index'])->name('credit-memos.index');
    Route::post('credit-memos/bulk-print', [AdminCreditMemoController::class, 'bulkPrint'])->name('credit-memos.bulk-print');
    Route::get('credit-memos/create', [AdminCreditMemoController::class, 'create'])->name('credit-memos.create');
    Route::post('credit-memos', [AdminCreditMemoController::class, 'store'])->name('credit-memos.store');
    Route::get('credit-memos/{creditMemo}/print', [AdminCreditMemoController::class, 'print'])->name('credit-memos.print');
    Route::get('credit-memos/{creditMemo}', [AdminCreditMemoController::class, 'show'])->name('credit-memos.show');
    Route::post('credit-memos/{creditMemo}/issue', [AdminCreditMemoController::class, 'issue'])->name('credit-memos.issue');
    Route::post('credit-memos/{creditMemo}/void', [AdminCreditMemoController::class, 'void'])->name('credit-memos.void');
    Route::get('invoices/{invoice}/download', [AdminInvoiceController::class, 'download'])->name('invoices.download');
    Route::get('shipments', [AdminShipmentController::class, 'index'])->name('shipments.index');
    Route::post('invoices/{invoice}/send', [AdminInvoiceController::class, 'send'])->name('invoices.send');
    Route::post('shipments/{shipment}/tracking', [AdminShipmentController::class, 'updateTracking'])->name('shipments.tracking');
    Route::post('shipments/{shipment}/status', [AdminShipmentController::class, 'updateStatus'])->name('shipments.status');
    Route::get('{order}', [AdminOrderController::class, 'show'])->name('show');
    Route::post('{order}/record-payment', [AdminOrderController::class, 'recordPayment'])->name('record-payment');
    Route::post('{order}/refund-payment/{payment}', [AdminOrderController::class, 'refundPayment'])->name('refund-payment');
    Route::post('{order}/status', [AdminOrderController::class, 'updateStatus'])->name('update-status');
    Route::post('{order}/note', [AdminOrderController::class, 'addNote'])->name('add-note');
    Route::post('{order}/invoices', [AdminInvoiceController::class, 'store'])->name('invoices.store');
    Route::post('{order}/shipments', [AdminShipmentController::class, 'store'])->name('shipments.store');
});

Route::middleware(['web', 'auth'])->prefix('account')->name('account.')->group(function () {
    Route::get('orders', [AccountOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order_number}/invoices/{invoice}/download', [AccountOrderController::class, 'downloadInvoice'])->name('orders.invoices.download');
    Route::get('orders/{order_number}', [AccountOrderController::class, 'show'])->name('orders.show');
});

Route::group([], function () {
    Route::resource('orders', OrdersController::class)->names('orders')->only(['index', 'show']);
});
