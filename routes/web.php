<?php

use App\Http\Controllers\Api;
use App\Http\Controllers\InventoryPageController;
use App\Http\Controllers\PageController;
use App\Models\User;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    // ---- Pages (Blade + Alpine; data comes from the JSON API below) ----
    Route::get('/dashboard', [PageController::class, 'dashboard'])->name('dashboard');
    Route::get('/overview', [PageController::class, 'overview'])->middleware('owner')->name('overview');
    Route::get('/nursing', [PageController::class, 'nursing'])->middleware('role:nurse,frontdesk')->name('nursing');
    Route::get('/doctor', [PageController::class, 'doctor'])->middleware('role:doctor,frontdesk')->name('doctor');
    Route::get('/triage/{visit}', [PageController::class, 'triage'])->middleware('role:nurse')->name('triage');
    Route::get('/consult/{visit}', [PageController::class, 'consult'])->middleware('role:doctor')->name('consult');
    Route::get('/registration', [PageController::class, 'registration'])->name('registration');
    Route::get('/schedule', [PageController::class, 'schedule'])->name('schedule');
    Route::get('/patients', [PageController::class, 'patients'])->name('patients');
    Route::get('/patients/{patient}', [PageController::class, 'patient'])->name('patients.show');
    Route::get('/visits', [PageController::class, 'visits'])->name('visits');

    // ---- Inventory, purchasing and sales: every screen is behind a per-person permission (see User::PERMISSIONS) ----
    $any = 'permission:'.implode(',', array_keys(User::PERMISSIONS));
    Route::prefix('inventory')->name('inventory.')->group(function () use ($any) {
        Route::get('/', [InventoryPageController::class, 'overview'])->middleware($any)->name('overview');
        Route::get('/items', [InventoryPageController::class, 'items'])->middleware('permission:view_inventory,manage_items,stock_adjustments,stock_reductions,write_off_stock')->name('items');
        Route::get('/daily-stock', [InventoryPageController::class, 'dailyStock'])->middleware('permission:view_stock_movements')->name('daily');
        Route::get('/profit', [InventoryPageController::class, 'profit'])->middleware('permission:see_costs')->name('profit');
        Route::get('/movements', [InventoryPageController::class, 'movements'])->middleware('permission:view_stock_movements')->name('movements');
        Route::get('/sales', [InventoryPageController::class, 'sales'])->middleware('permission:view_sales_history,view_all_sales')->name('sales');
        Route::get('/sales/new', [InventoryPageController::class, 'newSale'])->middleware('permission:make_sales,dispense_prescriptions')->name('sales.new');
        Route::get('/sales/{sale}/receipt', [InventoryPageController::class, 'receipt'])->middleware($any)->name('receipt');
        Route::get('/orders', [InventoryPageController::class, 'orders'])->middleware('permission:manage_orders,receive_stock,manage_vendors')->name('orders');
        Route::get('/vendors', [InventoryPageController::class, 'vendors'])->middleware('permission:manage_vendors,record_vendor_payments,manage_orders')->name('vendors');
        Route::get('/dispensing', [InventoryPageController::class, 'dispensing'])->middleware('permission:dispense_prescriptions')->name('dispensing');
        Route::get('/permissions', [InventoryPageController::class, 'permissions'])->middleware('owner')->name('permissions');
    });

    Route::get('/staff', fn () => view('pages.staff'))->middleware('owner')->name('staff');

    // ---- Profile (Breeze) ----
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ---- JSON API (same-origin, session + CSRF) ----
    Route::prefix('api')->name('api.')->middleware('throttle:240,1')->group(function () use ($any) {
        Route::get('dashboard', [Api\DashboardController::class, 'index'])->name('dashboard');
        Route::get('overview', [Api\ClinicOverviewController::class, 'index'])->middleware('owner')->name('overview');
        Route::get('doctors', [Api\StaffController::class, 'doctors'])->name('doctors');
        Route::middleware('owner')->prefix('staff')->name('staff.')->group(function () {
            Route::get('/', [Api\StaffAdminController::class, 'index'])->name('index');
            Route::post('/', [Api\StaffAdminController::class, 'store'])->name('store');
            Route::patch('{user}', [Api\StaffAdminController::class, 'update'])->name('update');
            Route::post('{user}/reset-password', [Api\StaffAdminController::class, 'resetPassword'])->name('reset');
        });
        Route::post('stock-hints', Api\StockHintController::class)->middleware('role:doctor')->name('stock-hints');

        Route::get('patients', [Api\PatientController::class, 'index'])->name('patients.index');
        Route::post('patients', [Api\PatientController::class, 'store'])->name('patients.store');
        Route::get('patients/{patient}', [Api\PatientController::class, 'show'])->name('patients.show');
        Route::patch('patients/{patient}', [Api\PatientController::class, 'update'])->name('patients.update');
        Route::get('patients/{patient}/chart', [Api\PatientController::class, 'chart'])->name('patients.chart');

        Route::get('visits', [Api\VisitController::class, 'index'])->name('visits.index');
        Route::post('visits', [Api\VisitController::class, 'store'])->name('visits.store');
        Route::get('visits/{visit}', [Api\VisitController::class, 'show'])->name('visits.show');
        Route::post('visits/{visit}/check-in', [Api\VisitController::class, 'checkIn'])->name('visits.checkin');
        Route::post('visits/{visit}/no-show', [Api\VisitController::class, 'noShow'])->name('visits.noshow');

        Route::put('visits/{visit}/triage', [Api\TriageController::class, 'update'])->middleware('role:nurse')->name('triage.update');
        Route::post('visits/{visit}/consult/start', [Api\ConsultationController::class, 'start'])->middleware('role:doctor')->name('consult.start');
        Route::put('visits/{visit}/consult', [Api\ConsultationController::class, 'update'])->middleware('role:doctor')->name('consult.update');
        Route::post('visits/{visit}/consult/amend', [Api\ConsultationController::class, 'amend'])->middleware('role:doctor')->name('consult.amend');

        Route::prefix('inventory')->name('inventory.')->group(function () use ($any) {
            $I = 'App\\Http\\Controllers\\Api\\Inventory\\';
            $lookup = 'permission:view_inventory,manage_items,stock_adjustments,stock_reductions,write_off_stock,make_sales,dispense_prescriptions,manage_orders,receive_stock';
            $lists = 'permission:view_inventory,manage_items,stock_adjustments,stock_reductions,write_off_stock';

            Route::get('overview', [$I.'OverviewController', 'index'])->middleware($any)->name('overview');

            Route::get('items', [$I.'ItemController', 'index'])->middleware($lists)->name('items.index');
            Route::get('items/lookup', [$I.'ItemController', 'lookup'])->middleware($lookup)->name('items.lookup');
            Route::post('items', [$I.'ItemController', 'store'])->middleware('permission:manage_items')->name('items.store');
            Route::get('items/{item}', [$I.'ItemController', 'show'])->middleware($lists)->name('items.show');
            Route::patch('items/{item}', [$I.'ItemController', 'update'])->middleware('permission:manage_items')->name('items.update');
            Route::delete('items/{item}', [$I.'ItemController', 'destroy'])->middleware('permission:manage_items')->name('items.destroy');
            Route::get('items/{item}/batches', [$I.'ItemController', 'batches'])->middleware($lists)->name('items.batches');
            Route::post('items/{item}/adjust', [$I.'ItemController', 'adjust'])->middleware('permission:stock_adjustments,stock_reductions')->name('items.adjust');
            Route::post('items/{item}/write-off', [$I.'ItemController', 'writeOff'])->middleware('permission:write_off_stock')->name('items.writeoff');

            Route::get('movements', [$I.'MovementController', 'index'])->middleware('permission:view_stock_movements')->name('movements');

            Route::get('daily-stock', [$I.'DailyStockController', 'index'])->middleware('permission:view_stock_movements')->name('daily');

            // Profit and what the shelf is worth: the same people who may see costs.
            Route::get('profit', [$I.'ProfitStockController', 'index'])->middleware('permission:see_costs')->name('profit');
            Route::get('stock-valuation', [$I.'ProfitStockController', 'valuation'])->middleware('permission:see_costs')->name('valuation');

            Route::get('vendors', [$I.'VendorController', 'index'])->middleware('permission:manage_vendors,record_vendor_payments,manage_orders,receive_stock')->name('vendors.index');
            Route::post('vendors', [$I.'VendorController', 'store'])->middleware('permission:manage_vendors')->name('vendors.store');
            Route::get('vendors/{vendor}', [$I.'VendorController', 'show'])->middleware('permission:manage_vendors,record_vendor_payments')->name('vendors.show');
            Route::patch('vendors/{vendor}', [$I.'VendorController', 'update'])->middleware('permission:manage_vendors')->name('vendors.update');
            Route::delete('vendors/{vendor}', [$I.'VendorController', 'destroy'])->middleware('permission:manage_vendors')->name('vendors.destroy');
            Route::post('vendors/{vendor}/payments', [$I.'VendorController', 'pay'])->middleware('permission:record_vendor_payments')->name('vendors.pay');

            $orders = 'permission:manage_orders,receive_stock,manage_vendors';
            Route::get('purchase-orders', [$I.'PurchaseOrderController', 'index'])->middleware($orders)->name('po.index');
            Route::post('purchase-orders', [$I.'PurchaseOrderController', 'store'])->middleware('permission:manage_orders')->name('po.store');
            Route::get('purchase-orders/{purchaseOrder}', [$I.'PurchaseOrderController', 'show'])->middleware($orders)->name('po.show');
            Route::put('purchase-orders/{purchaseOrder}', [$I.'PurchaseOrderController', 'update'])->middleware('permission:manage_orders')->name('po.update');
            Route::post('purchase-orders/{purchaseOrder}/send', [$I.'PurchaseOrderController', 'send'])->middleware('permission:manage_orders')->name('po.send');
            Route::post('purchase-orders/{purchaseOrder}/cancel', [$I.'PurchaseOrderController', 'cancel'])->middleware('permission:manage_orders')->name('po.cancel');
            Route::post('purchase-orders/{purchaseOrder}/receive', [$I.'PurchaseOrderController', 'receive'])->middleware('permission:receive_stock')->name('po.receive');

            Route::get('receipts', [$I.'GoodsReceiptController', 'index'])->middleware($orders)->name('grn.index');
            Route::post('receipts', [$I.'GoodsReceiptController', 'store'])->middleware('permission:receive_stock')->name('grn.store');
            Route::get('receipts/{goodsReceipt}', [$I.'GoodsReceiptController', 'show'])->middleware($orders)->name('grn.show');

            Route::get('sales', [$I.'SaleController', 'index'])->middleware('permission:view_sales_history,view_all_sales')->name('sales.index');
            Route::get('sales/export', [$I.'SaleController', 'export'])->middleware('permission:view_all_sales')->name('sales.export');
            Route::post('sales', [$I.'SaleController', 'store'])->middleware('permission:make_sales,dispense_prescriptions')->name('sales.store');
            Route::get('sales/{sale}', [$I.'SaleController', 'show'])->middleware('permission:view_sales_history,view_all_sales')->name('sales.show');
            Route::post('sales/{sale}/refund', [$I.'SaleController', 'refund'])->middleware('permission:process_returns')->name('sales.refund');

            Route::get('dispensing', [$I.'DispensingController', 'index'])->middleware('permission:dispense_prescriptions')->name('dispensing.index');
            Route::get('dispensing/{visit}', [$I.'DispensingController', 'show'])->middleware('permission:dispense_prescriptions')->name('dispensing.show');

            Route::get('permissions', [$I.'PermissionController', 'index'])->middleware('owner')->name('permissions.index');
            Route::put('permissions/{user}', [$I.'PermissionController', 'update'])->middleware('owner')->name('permissions.update');
        });
    });
});

require __DIR__.'/auth.php';
