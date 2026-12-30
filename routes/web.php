<?php

use App\Http\Controllers\BadStockController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchTransactionController;
use App\Http\Controllers\MasterImportController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\CarTypeController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\DeliveryReceiptController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeLetterController;
use App\Http\Controllers\EmployeeProfileChangeController;
use App\Http\Controllers\EmployeeTransferController;
use App\Http\Controllers\GoodStockController;
use App\Http\Controllers\GroupCustomerController;
use App\Http\Controllers\HumanCapitalUserController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemGroupController;
use App\Http\Controllers\ItemTypeController;
use App\Http\Controllers\MobileWorkspaceController;
use App\Http\Controllers\JobPositionController;
use App\Http\Controllers\OtpGateController;
use App\Http\Middleware\ConfirmTransactionStatus;
use App\Http\Controllers\OrganizationChartController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ReturnStockController;
use App\Http\Controllers\PurchasePriceController;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\SalesInvoiceController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SalesPriceController;
use App\Http\Controllers\SalesmanController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionPrintController;
use App\Http\Controllers\TwoFactorSetupController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WarehouseLoadController;
use App\Http\Middleware\RequireTransactionLocation;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth/login');
});
Route::get('/verifikasi-surat/{token}', [EmployeeLetterController::class, 'verify'])->middleware('signed')->whereUuid('token')->name('letters.verify');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/otp-gate', [OtpGateController::class, 'show'])->name('otp.gate');
    Route::post('/otp-gate', [OtpGateController::class, 'verify'])->name('otp.gate.verify');
    Route::get('/two-factor/setup', [TwoFactorSetupController::class, 'show'])->name('twofactor.setup');
    Route::post('/two-factor/setup/start', [TwoFactorSetupController::class, 'start'])->name('twofactor.setup.start');
    Route::post('/two-factor/setup/confirm', [TwoFactorSetupController::class, 'confirm'])->name('twofactor.setup.confirm');

    Route::middleware(['twofactor.enforced', 'branch.context'])->group(function () {
        Route::prefix('human-capital')->name('human-capital.')->middleware('role.access')->group(function () {
            Route::get('surat', [EmployeeLetterController::class, 'index'])->name('letters.index');
            Route::get('surat/buat', [EmployeeLetterController::class, 'create'])->name('letters.create');
            Route::post('surat', [EmployeeLetterController::class, 'store'])->name('letters.store');
            Route::get('surat/{id}', [EmployeeLetterController::class, 'show'])->whereNumber('id')->name('letters.show');
            Route::get('surat/{id}/cetak', [EmployeeLetterController::class, 'print'])->whereNumber('id')->name('letters.print');
            Route::get('surat/{id}/unduh', [EmployeeLetterController::class, 'download'])->whereNumber('id')->name('letters.download');
            Route::post('surat/{id}/setujui', [EmployeeLetterController::class, 'approve'])->whereNumber('id')->name('letters.approve');
            Route::get('manager-self-service', [EmployeeProfileChangeController::class, 'index'])->name('profile-changes.index');
            Route::post('manager-self-service/{id}', [EmployeeProfileChangeController::class, 'review'])->whereNumber('id')->name('profile-changes.review');
            Route::resource('users', HumanCapitalUserController::class)->except(['show', 'destroy']);
            Route::delete('teams/{team}', [HumanCapitalUserController::class, 'destroyTeam'])->name('teams.destroy');
            Route::resource('employees', EmployeeController::class);
            Route::resource('positions', JobPositionController::class)->except('show');
            Route::resource('branches', BranchController::class)->only(['index', 'create', 'store', 'edit', 'update']);
            Route::get('organization-chart', [OrganizationChartController::class, 'index'])->name('organization-chart.index');
            Route::get('transfers/options', [EmployeeTransferController::class, 'options'])->name('transfers.options');
            Route::resource('transfers', EmployeeTransferController::class)->only(['index', 'create', 'store']);
        });

        Route::view('/profil-saya', 'profile.detail')->name('profile.detail');
        Route::post('/profil-saya/perubahan', [EmployeeProfileChangeController::class, 'store'])->name('profile-changes.store');
        Route::get('/dashboard', [BranchTransactionController::class, 'dashboard'])->name('dashboard');
        Route::get('administrasi-log-data/log-user', [AuditLogController::class, 'index'])->middleware('role.access')->name('user-logs.index');
        Route::post('user-activity/heartbeat', [AuditLogController::class, 'heartbeat'])->middleware('throttle:30,1')->name('user-activity.heartbeat');

        Route::prefix('mobile')->name('mobile.')->middleware('can:use-mobile-workspace')->group(function () {
            Route::get('administrasi', [EmployeeLetterController::class, 'index'])->name('letters.index');
            Route::get('administrasi/buat', [EmployeeLetterController::class, 'create'])->name('letters.create');
            Route::post('administrasi', [EmployeeLetterController::class, 'store'])->name('letters.store');
            Route::get('administrasi/{id}', [EmployeeLetterController::class, 'show'])->whereNumber('id')->name('letters.show');
            Route::get('administrasi/{id}/cetak', [EmployeeLetterController::class, 'print'])->whereNumber('id')->name('letters.print');
            Route::get('administrasi/{id}/unduh', [EmployeeLetterController::class, 'download'])->whereNumber('id')->name('letters.download');
            Route::get('/', [MobileWorkspaceController::class, 'dashboard'])->name('dashboard');
            Route::get('profil', [MobileWorkspaceController::class, 'profile'])->name('profile');

            Route::middleware('mobile.location')->group(function () {
                Route::get('data/{section}', [MobileWorkspaceController::class, 'listing'])
                    ->whereIn('section', ['orders', 'customers', 'items', 'loads', 'cars', 'good-stock', 'bad-stock', 'return-stock'])
                    ->name('listing');
            });

            Route::middleware(['role.access:salesman', 'mobile.location'])->group(function () {
                Route::resource('sales-order', SalesOrderController::class)->only('create', 'store', 'edit', 'update', 'destroy')
                    ->parameters(['sales-order' => 'salesOrder'])->names('sales-orders');
                Route::resource('customer', CustomerController::class)->only('create', 'store')->names('customers');
            });
        });

        Route::prefix('administrasi-log-data')->name('master-imports.')->controller(MasterImportController::class)->group(function () {
            Route::get('import', 'index')->name('index');
            Route::get('import/{master}/template', 'template')->name('template');
            Route::post('import/{master}/validasi', 'preview')->name('preview');
            Route::get('riwayat', 'history')->name('history');
            Route::get('riwayat/{id}', 'show')->whereNumber('id')->name('show');
            Route::post('riwayat/{id}/konfirmasi', 'confirm')->whereNumber('id')->name('confirm');
        });

        Route::get('transaksi-cabang', [BranchTransactionController::class, 'index'])->name('branch-transactions.index');
        Route::get('transaksi-cabang/{transaction}', [BranchTransactionController::class, 'show'])->whereNumber('transaction')->name('branch-transactions.show');

        Route::resource('barang', ItemController::class)
            ->middleware('role.access')
            ->except(['show'])
            ->parameters(['barang' => 'item'])
            ->names('items');

        Route::post('barang/{item}/toggle-status', [ItemController::class, 'toggleStatus'])
            ->middleware('role.access')
            ->name('items.toggle-status');

        Route::resource('supplier', SupplierController::class)
            ->middleware('role.access')
            ->except(['show'])
            ->parameters(['supplier' => 'supplier'])
            ->names('suppliers');

        Route::post('supplier/{supplier}/toggle-status', [SupplierController::class, 'toggleStatus'])
            ->middleware('role.access')
            ->name('suppliers.toggle-status');

        Route::resource('group-customer', GroupCustomerController::class)
            ->middleware('role.access')
            ->except(['show'])
            ->parameters(['group-customer' => 'groupCustomer'])
            ->names('group-customers');

        Route::resource('customer', CustomerController::class)
            ->middleware('role.access')
            ->except(['show'])
            ->parameters(['customer' => 'customer'])
            ->names('customers');

        Route::post('customer/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])
            ->middleware('role.access')
            ->name('customers.toggle-status');

        Route::resource('salesman', SalesmanController::class)
            ->middleware('role.access')
            ->except(['show'])
            ->parameters(['salesman' => 'salesman'])
            ->names('salesmen');

        Route::resource('gudang', WarehouseController::class)
            ->except(['show'])
            ->parameters(['gudang' => 'warehouse'])
            ->names('warehouses');

        Route::post('gudang/{warehouse}/toggle-status', [WarehouseController::class, 'toggleStatus'])
            ->name('warehouses.toggle-status');

        Route::resource('jenis-mobil', CarTypeController::class)
            ->middleware('role.access:operations')
            ->except(['show'])
            ->parameters(['jenis-mobil' => 'car_type'])
            ->names('car-types');

        Route::resource('mobil', CarController::class)
            ->middleware('role.access:operations')
            ->except(['show'])
            ->parameters(['mobil' => 'car'])
            ->names('cars');

        Route::post('mobil/{car}/toggle-status', [CarController::class, 'toggleStatus'])
            ->middleware('role.access:operations')
            ->name('cars.toggle-status');

        Route::resource('gudang-goodstock', GoodStockController::class)
            ->middleware('role.access:operations')
            ->except(['show'])
            ->parameters(['gudang-goodstock' => 'good_stock'])
            ->names('good-stocks');

        Route::resource('gudang-badstock', BadStockController::class)
            ->middleware('role.access:operations')
            ->except(['show'])
            ->parameters(['gudang-badstock' => 'bad_stock'])
            ->names('bad-stocks');

        Route::resource('gudang-returstock', ReturnStockController::class)
            ->middleware('role.access:operations')
            ->except(['show'])
            ->parameters(['gudang-returstock' => 'retur_stock'])
            ->names('return-stocks');

        Route::resource('saldo-stok', StockController::class)
            ->middleware('role.access:operations,warehouse')
            ->except(['show', 'create', 'store'])
            ->parameters(['saldo-stok' => 'stock'])
            ->names('stocks');

        Route::resource('stok-kartu', StockMovementController::class)
            ->middleware('role.access:operations,warehouse')
            ->only(['index', 'show'])
            ->parameters(['stok-kartu' => 'stockMovement'])
            ->names('stock-movements');

        Route::get('cetak-operasional/{type}/{id}', TransactionPrintController::class)
            ->middleware('role.access:operations,warehouse')
            ->whereIn('type', ['deliveries', 'warehouse-loads'])
            ->whereNumber('id')
            ->name('operations.transactions.print');

        Route::post('load-barang-gudang/bulk-status', [WarehouseLoadController::class, 'bulkUpdateStatus'])
            ->middleware(['role.access:operations,warehouse', ConfirmTransactionStatus::class])
            ->name('warehouse-loads.bulk-status');

        Route::resource('load-barang-gudang', WarehouseLoadController::class)
            ->middleware(['role.access:operations,warehouse', ConfirmTransactionStatus::class])
            ->except(['show'])
            ->parameters(['load-barang-gudang' => 'load_barang_gudang'])
            ->names('warehouse-loads');

        Route::get('sales-order/{salesOrder}/pemenuhan', [DeliveryReceiptController::class, 'show'])
            ->middleware('role.access:finance,operations,warehouse')->name('sales-orders.fulfillment');
        Route::post('sales-order/{salesOrder}/penerimaan', [DeliveryReceiptController::class, 'store'])
            ->middleware('role.access:finance,operations,warehouse')->name('delivery-receipts.store');

        Route::post('delivery-order/bulk-status', [DeliveryController::class, 'bulkUpdateStatus'])
            ->middleware(['role.access:operations,warehouse', ConfirmTransactionStatus::class])
            ->name('deliveries.bulk-status');

        Route::resource('delivery-order', DeliveryController::class)
            ->middleware(['role.access:operations,warehouse', ConfirmTransactionStatus::class])
            ->except(['show'])
            ->parameters(['delivery-order' => 'delivery'])
            ->names('deliveries');

        Route::resource('jenis-barang', ItemTypeController::class)
            ->middleware('role.access')
            ->except(['show'])
            ->parameters(['jenis-barang' => 'jenis_barang'])
            ->names('item-types');

        Route::resource('group-barang', ItemGroupController::class)
            ->middleware('role.access')
            ->except(['show'])
            ->parameters(['group-barang' => 'group_barang'])
            ->names('item-groups');

        Route::resource('satuan-barang', UnitController::class)
            ->middleware('role.access')
            ->except(['show'])
            ->parameters(['satuan-barang' => 'satuan_barang'])
            ->names('units');

        Route::get('cetak-transaksi/{type}/{id}', TransactionPrintController::class)
            ->middleware(['role.access:finance', RequireTransactionLocation::class])
            ->whereIn('type', ['sales-orders', 'sales-invoices', 'penjualans', 'purchase-orders', 'purchase-invoices', 'pembelians'])
            ->whereNumber('id')
            ->name('transactions.print');

        Route::resource('purchase-order', PurchaseOrderController::class)
            ->middleware(['role.access:finance', RequireTransactionLocation::class, ConfirmTransactionStatus::class])
            ->except(['show'])
            ->parameters(['purchase-order' => 'purchaseOrder'])
            ->names('purchase-orders');

        Route::post('purchase-order/bulk-status', [PurchaseOrderController::class, 'bulkUpdateStatus'])
            ->middleware(['role.access:finance', RequireTransactionLocation::class, ConfirmTransactionStatus::class])
            ->name('purchase-orders.bulk-status');

        Route::resource('invoice-pembelian', PurchaseInvoiceController::class)
            ->middleware(['role.access:finance', RequireTransactionLocation::class, ConfirmTransactionStatus::class])
            ->except(['show'])
            ->parameters(['invoice-pembelian' => 'purchaseInvoice'])
            ->names('purchase-invoices');

        Route::post('invoice-pembelian/bulk-status', [PurchaseInvoiceController::class, 'bulkUpdateStatus'])
            ->middleware(['role.access:finance', RequireTransactionLocation::class, ConfirmTransactionStatus::class])
            ->name('purchase-invoices.bulk-status');

        Route::resource('harga-beli', PurchasePriceController::class)
            ->middleware('role.access:finance')
            ->except(['show'])
            ->parameters(['harga-beli' => 'purchasePrice'])
            ->names('purchase-prices');

        Route::post('sales-order/bulk-status', [SalesOrderController::class, 'bulkUpdateStatus'])
            ->middleware(['role.access:finance', RequireTransactionLocation::class, ConfirmTransactionStatus::class])
            ->name('sales-orders.bulk-status');

        Route::resource('sales-order', SalesOrderController::class)
            ->middleware(['role.access:finance', RequireTransactionLocation::class, ConfirmTransactionStatus::class])
            ->except(['show'])
            ->parameters(['sales-order' => 'salesOrder'])
            ->names('sales-orders');

        Route::resource('penjualan', PenjualanController::class)
            ->middleware(['role.access:finance', RequireTransactionLocation::class, ConfirmTransactionStatus::class])
            ->except(['show', 'create', 'store'])
            ->parameters(['penjualan' => 'penjualan'])
            ->names('penjualans');

        Route::get('pembelian', [PembelianController::class, 'index'])
            ->middleware(['role.access:finance', RequireTransactionLocation::class])
            ->name('pembelians.index');

        Route::post('sales-invoice/bulk-status', [SalesInvoiceController::class, 'bulkUpdateStatus'])
            ->middleware(['role.access:finance', RequireTransactionLocation::class, ConfirmTransactionStatus::class])
            ->name('sales-invoices.bulk-status');

        Route::resource('sales-invoice', SalesInvoiceController::class)
            ->middleware(['role.access:finance', RequireTransactionLocation::class, ConfirmTransactionStatus::class])
            ->except(['show'])
            ->parameters(['sales-invoice' => 'salesInvoice'])
            ->names('sales-invoices');

        Route::resource('harga-jual', SalesPriceController::class)
            ->middleware('role.access:finance')
            ->except(['show'])
            ->parameters(['harga-jual' => 'salesPrice'])
            ->names('sales-prices');
    });
});
