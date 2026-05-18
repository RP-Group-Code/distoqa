<?php

use App\Http\Controllers\BadStockController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\CarTypeController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\GoodStockController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemGroupController;
use App\Http\Controllers\ItemTypeController;
use App\Http\Controllers\OtpGateController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ReturnStockController;
use App\Http\Controllers\PurchasePriceController;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\SalesInvoiceController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SalesPriceController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TwoFactorSetupController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\WarehouseLoadController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth/login');
});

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

    Route::middleware('twofactor.enforced')->group(function () {
        Route::get('/dashboard', function () {
            return view('dashboard');
        })->name('dashboard');

        Route::resource('barang', ItemController::class)
            ->except(['show'])
            ->parameters(['barang' => 'item'])
            ->names('items');

        Route::resource('supplier', SupplierController::class)
            ->except(['show'])
            ->parameters(['supplier' => 'supplier'])
            ->names('suppliers');

        Route::resource('gudang', WarehouseController::class)
            ->except(['show'])
            ->parameters(['gudang' => 'warehouse'])
            ->names('warehouses');

        Route::resource('jenis-mobil', CarTypeController::class)
            ->except(['show'])
            ->parameters(['jenis-mobil' => 'car_type'])
            ->names('car-types');

        Route::resource('mobil', CarController::class)
            ->except(['show'])
            ->parameters(['mobil' => 'car'])
            ->names('cars');

        Route::resource('gudang-goodstock', GoodStockController::class)
            ->except(['show'])
            ->parameters(['gudang-goodstock' => 'good_stock'])
            ->names('good-stocks');

        Route::resource('gudang-badstock', BadStockController::class)
            ->except(['show'])
            ->parameters(['gudang-badstock' => 'bad_stock'])
            ->names('bad-stocks');

        Route::resource('gudang-returstock', ReturnStockController::class)
            ->except(['show'])
            ->parameters(['gudang-returstock' => 'retur_stock'])
            ->names('return-stocks');

        Route::resource('load-barang-gudang', WarehouseLoadController::class)
            ->except(['show'])
            ->parameters(['load-barang-gudang' => 'load_barang_gudang'])
            ->names('warehouse-loads');

        Route::resource('delivery-order', DeliveryController::class)
            ->except(['show'])
            ->parameters(['delivery-order' => 'delivery'])
            ->names('deliveries');

        Route::resource('jenis-barang', ItemTypeController::class)
            ->except(['show'])
            ->parameters(['jenis-barang' => 'jenis_barang'])
            ->names('item-types');

        Route::resource('group-barang', ItemGroupController::class)
            ->except(['show'])
            ->parameters(['group-barang' => 'group_barang'])
            ->names('item-groups');

        Route::resource('satuan-barang', UnitController::class)
            ->except(['show'])
            ->parameters(['satuan-barang' => 'satuan_barang'])
            ->names('units');

        Route::resource('purchase-order', PurchaseOrderController::class)
            ->except(['show'])
            ->parameters(['purchase-order' => 'purchaseOrder'])
            ->names('purchase-orders');

        Route::resource('invoice-pembelian', PurchaseInvoiceController::class)
            ->except(['show'])
            ->parameters(['invoice-pembelian' => 'purchaseInvoice'])
            ->names('purchase-invoices');

        Route::resource('harga-beli', PurchasePriceController::class)
            ->except(['show'])
            ->parameters(['harga-beli' => 'purchasePrice'])
            ->names('purchase-prices');

        Route::resource('sales-order', SalesOrderController::class)
            ->except(['show'])
            ->parameters(['sales-order' => 'salesOrder'])
            ->names('sales-orders');

        Route::resource('penjualan', PenjualanController::class)
            ->except(['show'])
            ->parameters(['penjualan' => 'penjualan'])
            ->names('penjualans');

        Route::resource('sales-invoice', SalesInvoiceController::class)
            ->except(['show'])
            ->parameters(['sales-invoice' => 'salesInvoice'])
            ->names('sales-invoices');

        Route::resource('harga-jual', SalesPriceController::class)
            ->except(['show'])
            ->parameters(['harga-jual' => 'salesPrice'])
            ->names('sales-prices');
    });
});
