<?php

use App\Http\Controllers\DocumentReportController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\SupplierController;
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

Route::get('/', function () {
    return view('welcome');
});

// Hanya admin dan manager yang dapat masuk ke area operasional.
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'role:admin,manager,staff_toko', 'store.assigned'])->name('dashboard');

Route::middleware(['auth', 'role:admin,manager,staff_toko'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Rute khusus Admin saja
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin-area', function () {
        return 'Selamat datang di Ruang Rahasia Admin!';
    })->name('admin.area');
});

// Rute operasional admin dan manager.
Route::middleware(['auth', 'role:admin,manager'])->group(function () {
    Route::get('/manager-area', function () {
        return 'Selamat datang di Ruang Pengawasan Manager!';
    })->name('manager.area');
});

// Staf hanya dapat membaca katalog dan saldo stok yang otomatis dibatasi ke tokonya.
Route::middleware(['auth', 'role:admin,manager,staff_toko', 'store.assigned'])->group(function () {
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
});

// Admin adalah satu-satunya peran yang dapat mengubah master produk.
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
    Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
    Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

    Route::get('/stores', [StoreController::class, 'index'])->name('stores.index');
    Route::get('/stores/create', [StoreController::class, 'create'])->name('stores.create');
    Route::post('/stores', [StoreController::class, 'store'])->name('stores.store');
    Route::get('/stores/{store}/edit', [StoreController::class, 'edit'])->name('stores.edit');
    Route::put('/stores/{store}', [StoreController::class, 'update'])->name('stores.update');
    Route::delete('/stores/{store}', [StoreController::class, 'destroy'])->name('stores.destroy');
});

// Hanya admin yang dapat mendata barang masuk dari supplier ke gudang utama.
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/purchase-returns', [PurchaseReturnController::class, 'index'])
        ->name('purchase-returns.index');
    Route::get('/goods-receipts/create', [GoodsReceiptController::class, 'create'])->name('goods-receipts.create');
    Route::post('/goods-receipts', [GoodsReceiptController::class, 'store'])->name('goods-receipts.store');
    Route::get('/goods-receipts/{purchase}/edit', [GoodsReceiptController::class, 'edit'])
        ->name('goods-receipts.edit');
    Route::patch('/goods-receipts/{purchase}', [GoodsReceiptController::class, 'update'])
        ->name('goods-receipts.update');
    Route::get('/goods-receipts/{purchase}/items/{purchaseItem}/returns/create', [PurchaseReturnController::class, 'create'])
        ->name('purchase-returns.create');
    Route::post('/goods-receipts/{purchase}/items/{purchaseItem}/returns', [PurchaseReturnController::class, 'store'])
        ->name('purchase-returns.store');
});

// Admin dan manager dapat meninjau invoice dan riwayat dokumen inventaris.
Route::middleware(['auth', 'role:admin,manager'])->group(function () {
    Route::get('/goods-receipts/{purchase}', [GoodsReceiptController::class, 'show'])
        ->name('goods-receipts.show');
    Route::get('/reports/documents', [DocumentReportController::class, 'index'])
        ->name('reports.documents');
});

// Semua akun operasional dapat melihat status penerimaan dalam lingkup toko yang diizinkan.
Route::middleware(['auth', 'role:admin,manager,staff_toko', 'store.assigned'])->group(function () {
    Route::get('/stock-transfers/receiving', [StockTransferController::class, 'receiving'])
        ->name('stock-transfers.receiving');
    Route::get('/stock-transfers/{stockTransfer}/document', [StockTransferController::class, 'document'])
        ->name('stock-transfers.document');
});

// Penerimaan fisik dilakukan hanya oleh staf cabang tujuan.
Route::middleware(['auth', 'role:staff_toko', 'store.assigned'])->group(function () {
    Route::post('/stock-transfers/{stockTransfer}/receive', [StockTransferController::class, 'receive'])
        ->name('stock-transfers.receive');
});

// Staf cabang mengajukan kebutuhan; permintaan belum mengurangi stok gudang.
Route::middleware(['auth', 'role:staff_toko', 'store.assigned'])->group(function () {
    Route::get('/stock-transfers/request', [StockTransferController::class, 'requestCreate'])
        ->name('stock-transfers.request.create');
    Route::post('/stock-transfers/request', [StockTransferController::class, 'request'])
        ->name('stock-transfers.request');
});

// Manager berperan sebagai gatekeeper independen untuk approval mutasi dan opname.
Route::middleware(['auth', 'role:manager'])->group(function () {
    Route::get('/purchase-returns/approvals', [PurchaseReturnController::class, 'approvals'])
        ->name('purchase-returns.approvals');
    Route::post('/purchase-returns/{purchaseReturn}/approve', [PurchaseReturnController::class, 'approve'])
        ->name('purchase-returns.approve');
    Route::post('/purchase-returns/{purchaseReturn}/reject', [PurchaseReturnController::class, 'reject'])
        ->name('purchase-returns.reject');

    Route::get('/stock-transfers/approvals', [StockTransferController::class, 'approvals'])
        ->name('stock-transfers.approvals');
    Route::post('/stock-transfers/{stockTransfer}/approve', [StockTransferController::class, 'approve'])
        ->name('stock-transfers.approve');
    Route::post('/stock-transfers/{stockTransfer}/reject', [StockTransferController::class, 'reject'])
        ->name('stock-transfers.reject');

    Route::get('/stock-opnames/approvals', [StockOpnameController::class, 'approvals'])
        ->name('stock-opnames.approvals');
    Route::post('/stock-opnames/{stockOpname}/approve', [StockOpnameController::class, 'approve'])
        ->name('stock-opnames.approve');
    Route::post('/stock-opnames/{stockOpname}/reject', [StockOpnameController::class, 'reject'])
        ->name('stock-opnames.reject');
});

Route::middleware(['auth', 'role:staff_toko', 'store.assigned'])->group(function () {
    Route::get('/stock-opnames/create', [StockOpnameController::class, 'create'])
        ->name('stock-opnames.create');
    Route::post('/stock-opnames', [StockOpnameController::class, 'store'])
        ->name('stock-opnames.store');
});
require __DIR__.'/auth.php';
