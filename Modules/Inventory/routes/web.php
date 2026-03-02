<?php

use Illuminate\Support\Facades\Route;
use Modules\Inventory\App\Http\Controllers\Admin\WarehouseController;
use Modules\Inventory\App\Http\Controllers\Admin\StockController;
use Modules\Inventory\App\Http\Controllers\Admin\MovementController;
use Modules\Inventory\App\Http\Controllers\Admin\TransferController;
use Modules\Inventory\App\Http\Controllers\Admin\ReservationController;
use Modules\Inventory\App\Http\Controllers\Admin\AdjustmentController;
use Modules\Inventory\App\Http\Controllers\Admin\ReplenishmentController;
use Modules\Inventory\App\Http\Controllers\Admin\ReportController;
use Modules\Inventory\App\Http\Controllers\Admin\SupplierOrderController;
use Modules\Inventory\App\Http\Controllers\Admin\SettingsController;
use Modules\Inventory\App\Http\Controllers\Admin\ProductPickerController;

/*
|--------------------------------------------------------------------------
| Inventory Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'auth'])->prefix('admin/inventory')->name('inventory.admin.')->group(function () {
    Route::resource('warehouses', WarehouseController::class)->except(['show']);
    Route::get('stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('stock/product/{product}', [StockController::class, 'show'])->name('stock.show');
    Route::put('stock/{stock}/reorder-point', [StockController::class, 'updateReorderPoint'])->name('stock.update-reorder-point');
    Route::get('stock/export', [StockController::class, 'export'])->name('stock.export');
    Route::post('stock/import', [StockController::class, 'import'])->name('stock.import');
    Route::get('movements', [MovementController::class, 'index'])->name('movements.index');
    Route::get('movements/export', [MovementController::class, 'export'])->name('movements.export');
    Route::get('transfers', [TransferController::class, 'index'])->name('transfers.index');
    Route::get('transfers/create', [TransferController::class, 'create'])->name('transfers.create');
    Route::post('transfers', [TransferController::class, 'store'])->name('transfers.store');
    Route::get('transfers/{transfer}', [TransferController::class, 'show'])->name('transfers.show');
    Route::get('transfers/{transfer}/edit', [TransferController::class, 'edit'])->name('transfers.edit');
    Route::put('transfers/{transfer}', [TransferController::class, 'update'])->name('transfers.update');
    Route::delete('transfers/{transfer}', [TransferController::class, 'destroy'])->name('transfers.destroy');
    Route::post('transfers/{transfer}/complete', [TransferController::class, 'complete'])->name('transfers.complete');
    Route::post('transfers/{transfer}/void', [TransferController::class, 'void'])->name('transfers.void');
    Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('replenishments', [ReplenishmentController::class, 'index'])->name('replenishments.index');
    Route::get('replenishments/create', [ReplenishmentController::class, 'create'])->name('replenishments.create');
    Route::post('replenishments', [ReplenishmentController::class, 'store'])->name('replenishments.store');
    Route::get('replenishments/{replenishment}', [ReplenishmentController::class, 'show'])->name('replenishments.show');
    Route::put('replenishments/{replenishment}', [ReplenishmentController::class, 'update'])->name('replenishments.update');
    Route::put('replenishments/{replenishment}/items/{item}', [ReplenishmentController::class, 'updateItem'])->name('replenishments.items.update');
    Route::post('replenishments/{replenishment}/items', [ReplenishmentController::class, 'addItem'])->name('replenishments.items.add');
    Route::delete('replenishments/{replenishment}/items/{item}', [ReplenishmentController::class, 'removeItem'])->name('replenishments.items.remove');
    Route::post('replenishments/{replenishment}/mark-ordered', [ReplenishmentController::class, 'markOrdered'])->name('replenishments.mark-ordered');
    Route::post('replenishments/{replenishment}/receive', [ReplenishmentController::class, 'receive'])->name('replenishments.receive');
    Route::get('adjustments', [AdjustmentController::class, 'index'])->name('adjustments.index');
    Route::get('adjustments/create', [AdjustmentController::class, 'create'])->name('adjustments.create');
    Route::get('adjustments/{adjustment}', [AdjustmentController::class, 'show'])->name('adjustments.show');
    Route::get('products/search', [ProductPickerController::class, 'search'])->name('products.search');
    Route::post('adjustments', [AdjustmentController::class, 'store'])->name('adjustments.store');
    Route::post('adjustments/{adjustment}/apply', [AdjustmentController::class, 'apply'])->name('adjustments.apply');
    Route::post('adjustments/{adjustment}/void', [AdjustmentController::class, 'void'])->name('adjustments.void');
    Route::get('order-by-supplier', [SupplierOrderController::class, 'index'])->name('order-by-supplier.index');
    Route::get('order-by-supplier/export', [SupplierOrderController::class, 'export'])->name('order-by-supplier.export');
    Route::post('order-by-supplier/create-all', [SupplierOrderController::class, 'createAll'])->name('order-by-supplier.create-all');
    Route::post('order-by-supplier/create-replenishment', [SupplierOrderController::class, 'createReplenishment'])->name('order-by-supplier.create-replenishment');
    Route::get('order-by-supplier/group-items', [SupplierOrderController::class, 'groupItems'])->name('order-by-supplier.group-items');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export-low-stock', [ReportController::class, 'exportLowStock'])->name('reports.export-low-stock');
    Route::get('reports/export-overstock', [ReportController::class, 'exportOverstock'])->name('reports.export-overstock');
    Route::get('reports/export-reorder', [ReportController::class, 'exportReorderSuggestions'])->name('reports.export-reorder');
    Route::get('reports/export-all', [ReportController::class, 'exportAll'])->name('reports.export-all');
    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('settings', [SettingsController::class, 'update'])->name('settings.update');
});
