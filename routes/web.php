<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirectPurchaseController;
use App\Http\Controllers\EmployeeAccountController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\NeedRequestController;
use App\Http\Controllers\OperationalProcurementController;
use App\Http\Controllers\OperationManagerController;
use App\Http\Controllers\PasswordChangeController;
use App\Http\Controllers\ProcurementApprovalController;
use App\Http\Controllers\SupportStaffController;
use App\Http\Controllers\VendorManagementController;
use App\Http\Controllers\VendorOrderController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register/vendor', [AuthController::class, 'showRegistration'])->name('register');
    Route::post('/register/vendor', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password/change', [PasswordChangeController::class, 'edit'])->name('account.password.change');
    Route::put('/password/change', [PasswordChangeController::class, 'update'])->name('account.password.update');

    Route::middleware('password.change.required')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/{role}', [DashboardController::class, 'role'])->name('dashboard.role');
        Route::get('/kebutuhan-atk', [DashboardController::class, 'needs'])->name('needs.create');
        Route::post('/kebutuhan-atk', [NeedRequestController::class, 'store'])->name('needs.store');
        Route::get('/kebutuhan-atk/riwayat', [NeedRequestController::class, 'index'])->name('needs.index');
        Route::get('/kebutuhan-atk/{needRequest}', [NeedRequestController::class, 'show'])->name('needs.show');

        Route::prefix('vendor')->name('vendor.')->controller(VendorOrderController::class)->group(function () {
            Route::get('/dashboard', 'dashboard')->name('dashboard');
            Route::get('/orders', 'index')->name('orders.index');
            Route::get('/orders/{purchaseRequest}', 'show')->name('orders.show');
            Route::post('/orders/{purchaseRequest}/ship', 'ship')->name('orders.ship');
            Route::post('/orders/{purchaseRequest}/arrive', 'arrive')->name('orders.arrive');
        });

        Route::prefix('operational')->name('operational.')->group(function () {
            Route::get('/procurement', [OperationalProcurementController::class, 'index'])->name('procurement.index');
            Route::get('/procurement/create', [OperationalProcurementController::class, 'create'])->name('procurement.create');
            Route::post('/procurement', [OperationalProcurementController::class, 'store'])->name('procurement.store');
            Route::get('/receipts', [GoodsReceiptController::class, 'index'])->name('receipts.index');
            Route::get('/receipts/create/{purchaseRequest}', [GoodsReceiptController::class, 'create'])->name('receipts.create');
            Route::post('/receipts/{purchaseRequest}', [GoodsReceiptController::class, 'store'])->name('receipts.store');
            Route::get('/receipts/{goodsReceipt}', [GoodsReceiptController::class, 'show'])->name('receipts.show');
            Route::post('/receipts/{goodsReceipt}/confirm', [GoodsReceiptController::class, 'confirm'])->name('receipts.confirm');

            Route::get('/stock', [InventoryController::class, 'index'])->name('stock.index');
            Route::post('/stock', [InventoryController::class, 'store'])->name('stock.store');

            Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
            Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
            Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
            Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
            Route::put('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');

            Route::get('/direct-purchases', [DirectPurchaseController::class, 'index'])->name('direct-purchases.index');
            Route::get('/direct-purchases/create', [DirectPurchaseController::class, 'create'])->name('direct-purchases.create');
            Route::post('/direct-purchases', [DirectPurchaseController::class, 'store'])->name('direct-purchases.store');
            Route::get('/direct-purchases/{directPurchase}', [DirectPurchaseController::class, 'show'])->name('direct-purchases.show');
            Route::get('/direct-purchases/{directPurchase}/evidence', [DirectPurchaseController::class, 'downloadEvidence'])->name('direct-purchases.evidence');
            Route::get('/reports', [InventoryController::class, 'report'])->name('reports.index');
            Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');
            Route::post('/procurement/{purchaseRequest}/forward', [ProcurementApprovalController::class, 'forward'])->name('procurement.forward');
        });

        Route::prefix('support')->name('support.')->controller(SupportStaffController::class)->group(function () {
            Route::get('/items', 'items')->name('items.index');
            Route::get('/items/create', 'createItem')->name('items.create');
            Route::post('/items', 'storeItem')->name('items.store');
            Route::get('/items/{item}', 'showItem')->name('items.show');
            Route::get('/items/{item}/edit', 'editItem')->name('items.edit');
            Route::put('/items/{item}', 'updateItem')->name('items.update');
            Route::post('/items/{item}/toggle', 'toggleItem')->name('items.toggle');
            Route::delete('/items/{item}', 'deleteItem')->name('items.destroy');
            Route::get('/inspections', 'inspections')->name('inspections.index');
            Route::get('/inspections/{needRequest}', 'showInspection')->name('inspections.show');
            Route::post('/inspections/{needRequest}', 'inspect')->name('inspections.store');
            Route::get('/procurement', 'purchaseRequests')->name('procurement.index');
            Route::get('/procurement/create/{needRequest}', 'createPurchaseRequest')->name('procurement.create');
            Route::get('/procurement/{purchaseRequest}/revise', 'editProcurement')->name('procurement.revise');
            Route::put('/procurement/{purchaseRequest}/revise', 'resubmitProcurement')->name('procurement.resubmit');
            Route::get('/procurement/{purchaseRequest}/draft', 'editDraft')->name('procurement.draft');
            Route::put('/procurement/{purchaseRequest}/draft', 'updateDraft')->name('procurement.draft.update');
            Route::post('/procurement/{needRequest}', 'storePurchaseRequest')->name('procurement.store');
        });

        Route::prefix('support/vendors')->name('support.vendors.')->controller(VendorManagementController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{vendor}/edit', 'edit')->name('edit');
            Route::put('/{vendor}', 'update')->name('update');
            Route::post('/{vendor}/toggle-status', 'toggleStatus')->name('toggle-status');
            Route::post('/{vendor}/reset-password', 'resetPassword')->name('reset-password');
            Route::get('/{vendor}/temporary-password', 'showTemporaryPassword')->name('password.show');
            Route::delete('/{vendor}', 'delete')->name('destroy');
        });

        Route::prefix('manager')->name('manager.')->group(function () {
            Route::prefix('direct-purchases')->name('direct-purchases.')->controller(DirectPurchaseController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{directPurchase}', 'show')->name('show');
                Route::get('/{directPurchase}/evidence', 'downloadEvidence')->name('evidence');
            });

            Route::controller(OperationManagerController::class)->group(function () {
                Route::get('/dashboard', 'dashboard')->name('dashboard');
                Route::get('/approvals', 'approvals')->name('approvals.index');
                Route::get('/approvals/{needRequest}', 'showApproval')->name('approvals.show');
                Route::post('/approvals/{needRequest}/approve', 'approve')->name('approvals.approve');
                Route::post('/approvals/{needRequest}/reject', 'reject')->name('approvals.reject');
                Route::get('/reports/procurement', 'procurementReport')->name('reports.procurement');
                Route::get('/reports/procurement/export', 'exportProcurementReport')->name('reports.procurement.export');
                Route::get('/reports/expenses/export', 'exportExpenseReport')->name('reports.expenses.export');
                Route::get('/reports/expenses', 'expenseReport')->name('reports.expenses');
            });
            Route::get('/reports/assets/export', [AssetController::class, 'exportManagerReport'])->name('reports.assets.export');
            Route::get('/reports/assets', [AssetController::class, 'managerReport'])->name('reports.assets');
            Route::get('/procurements', [ProcurementApprovalController::class, 'index'])->name('procurements.index');
            Route::get('/procurements/{purchaseRequest}', [ProcurementApprovalController::class, 'show'])->name('procurements.show');
            Route::post('/procurements/{purchaseRequest}/decision', [ProcurementApprovalController::class, 'decide'])->name('procurements.decision');

            Route::controller(EmployeeAccountController::class)->group(function () {
                Route::get('/accounts/vendors', 'vendorVerifications')->name('accounts.vendors');
                Route::post('/accounts/vendors/{employee}/review', 'reviewVendor')->name('accounts.vendors.review');
                Route::get('/accounts', 'index')->name('accounts.index');
                Route::get('/accounts/create', 'create')->name('accounts.create');
                Route::post('/accounts', 'store')->name('accounts.store');
                Route::get('/accounts/{employee}/edit', 'edit')->name('accounts.edit');
                Route::put('/accounts/{employee}', 'update')->name('accounts.update');
                Route::post('/accounts/{employee}/status', 'toggleStatus')->name('accounts.status');
                Route::post('/accounts/{employee}/reset-password', 'resetPassword')->name('accounts.password.reset');
                Route::get('/accounts/{employee}/temporary-password', 'showTemporaryPassword')->name('accounts.password.show');
            });
        });
    });
});
