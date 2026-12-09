<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\SelfOrderController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\CourierController as AdminCourierController;
use App\Http\Controllers\Kurir\DashboardController as KurirDashboardController;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\Kasir\QrOrderController;
use App\Http\Controllers\Kasir\MenuController as KasirMenuController;
use App\Http\Controllers\Kasir\TableController as KasirTableController;
use App\Http\Controllers\Kasir\PaymentController as KasirPaymentController;
use App\Http\Controllers\Kasir\SalesReportController as KasirSalesReportController;

// Rute Dinamis Halaman Utama
Route::get('/', [ProductController::class, 'index']);
Route::get('/kategori', [ProductController::class, 'kategori']);
Route::get('/detail/{id}', [ProductController::class, 'detail']);

// RUTE TRACKING PESANAN LIVE (PUBLIC + SAME-DAY MAP)
Route::get('/lacak', [TrackingController::class, 'index'])->name('tracking.index');
Route::get('/lacak/{invoice}', [TrackingController::class, 'show'])->name('tracking.show');
Route::post('/lacak/{invoice}/ulasan', [TrackingController::class, 'storeReview'])->name('tracking.review.store');
Route::post('/lacak/{invoice}/push-subscribe', [TrackingController::class, 'storePushSubscription'])->name('tracking.push.subscribe')->middleware('throttle:30,1');
Route::get('/api/tracking/{invoice}', [TrackingController::class, 'apiStatus'])->name('api.tracking.status');

// RUTE GUEST (Belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

// RUTE BACKEND UMUM
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// RUTE KHUSUS ADMIN
Route::middleware(['auth', 'role:admin'])->group(function () {
    // Dashboard
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    // Kelola Produk
    Route::get('/admin/produk', [AdminProductController::class, 'produkIndex'])->name('admin.produk.index');
    Route::get('/admin/produk/tambah', [AdminProductController::class, 'produkCreate'])->name('admin.produk.create');
    Route::post('/admin/produk', [AdminProductController::class, 'produkStore'])->name('admin.produk.store');
    Route::get('/admin/produk/{id}/edit', [AdminProductController::class, 'produkEdit'])->name('admin.produk.edit');
    Route::put('/admin/produk/{id}', [AdminProductController::class, 'produkUpdate'])->name('admin.produk.update');
    Route::delete('/admin/produk/{id}', [AdminProductController::class, 'produkDestroy'])->name('admin.produk.destroy');

    // Kelola Stok
    Route::get('/admin/stok', [InventoryController::class, 'stokIndex'])->name('admin.stok.index');
    Route::get('/admin/stok/tambah', [InventoryController::class, 'stokCreate'])->name('admin.stok.create');
    Route::post('/admin/stok', [InventoryController::class, 'stokStore'])->name('admin.stok.store');

    // Laporan
    Route::get('/admin/laporan', [ReportController::class, 'laporanIndex'])->name('admin.laporan.index');
    Route::get('/admin/laporan/pdf', [ReportController::class, 'laporanPdf'])->name('admin.laporan.pdf');
    Route::get('/admin/laporan/excel', [ReportController::class, 'laporanExcel'])->name('admin.laporan.excel');

    // Kelola Kurir Internal
    Route::get('/admin/kurir', [AdminCourierController::class, 'index'])->name('admin.kurir.index');
    Route::get('/admin/kurir/tambah', [AdminCourierController::class, 'create'])->name('admin.kurir.create');
    Route::post('/admin/kurir', [AdminCourierController::class, 'store'])->name('admin.kurir.store');
    Route::get('/admin/kurir/{id}/edit', [AdminCourierController::class, 'edit'])->name('admin.kurir.edit');
    Route::put('/admin/kurir/{id}', [AdminCourierController::class, 'update'])->name('admin.kurir.update');
    Route::patch('/admin/kurir/{id}/toggle', [AdminCourierController::class, 'toggleActive'])->name('admin.kurir.toggle');
    Route::delete('/admin/kurir/{id}', [AdminCourierController::class, 'destroy'])->name('admin.kurir.destroy');

    // Pesanan & Panel Kurir Live Tracking + Assign Kurir & Resi Ekspedisi
    Route::get('/admin/pesanan/check-new', [OrderController::class, 'checkNew'])->name('admin.pesanan.checkNew');
    Route::get('/admin/pesanan', [OrderController::class, 'pesananIndex'])->name('admin.pesanan.index');
    Route::put('/admin/pesanan/{id}/status', [OrderController::class, 'pesananUpdateStatus'])->name('admin.pesanan.updateStatus');
    Route::put('/admin/pesanan/{id}/assign-courier', [OrderController::class, 'assignCourier'])->name('admin.pesanan.assignCourier');
    Route::put('/admin/pesanan/{id}/resi', [OrderController::class, 'updateResi'])->name('admin.pesanan.updateResi');
    Route::get('/admin/pesanan/{id}/kurir', [OrderController::class, 'courierPanel'])->name('admin.pesanan.courier');
    Route::post('/admin/pesanan/{id}/kurir/lokasi', [OrderController::class, 'updateCourierLocation'])->name('admin.pesanan.courier.location');
});

// RUTE KHUSUS KURIR (wajib login + role kurir)
Route::middleware(['auth', 'role:kurir'])->prefix('kurir')->name('kurir.')->group(function () {
    Route::redirect('/', '/kurir/dashboard')->name('home');
    Route::get('/dashboard', [KurirDashboardController::class, 'index'])->name('dashboard');
    Route::get('/antar/{id}', [KurirDashboardController::class, 'showDelivery'])->name('delivery.show');
    Route::post('/antar/{id}/lokasi', [KurirDashboardController::class, 'updateLocation'])->name('delivery.location');
    Route::post('/antar/{id}/selesai', [KurirDashboardController::class, 'completeDelivery'])->name('delivery.complete');
});

// RUTE KHUSUS KASIR (wajib login + role kasir)
Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    // 1. Dashboard Kasir
    Route::redirect('/', '/kasir/dashboard')->name('home');
    Route::get('/dashboard', [KasirDashboardController::class, 'index'])->name('dashboard');

    // 2. Pesanan QR Self-Ordering
    Route::get('/pesanan-qr', [QrOrderController::class, 'index'])->name('qr.index');
    Route::get('/pesanan-qr/check-new', [QrOrderController::class, 'checkNew'])->name('qr.checkNew');
    Route::patch('/pesanan-qr/{id}/terima-pembayaran', [QrOrderController::class, 'acceptPayment'])->name('qr.acceptPayment');
    Route::patch('/pesanan-qr/{id}/konfirmasi', [QrOrderController::class, 'confirm'])->name('qr.confirm');
    Route::patch('/pesanan-qr/{id}/tolak', [QrOrderController::class, 'reject'])->name('qr.reject');
    Route::patch('/pesanan-qr/{id}/status', [QrOrderController::class, 'updateStatus'])->name('qr.updateStatus');
    Route::patch('/pesanan-qr/{id}/verifikasi-pembayaran', [QrOrderController::class, 'verifyPayment'])->name('qr.verifyPayment');

    // 2b. Panel Pengelolaan Pesanan non QR
    Route::get('/pesanan-non-qr', [KasirController::class, 'nonQrIndex'])->name('nonqr.index');
    Route::patch('/pesanan-non-qr/{id}/status', [KasirController::class, 'nonQrUpdateStatus'])->name('nonqr.updateStatus');
    Route::patch('/pesanan-non-qr/{id}/tolak', [KasirController::class, 'nonQrReject'])->name('nonqr.reject');

    // 3. Menu & Kategori Produk
    Route::get('/menu', [KasirMenuController::class, 'index'])->name('menu.index');
    Route::get('/menu/tambah', [KasirMenuController::class, 'create'])->name('menu.create');
    Route::post('/menu', [KasirMenuController::class, 'store'])->name('menu.store');
    Route::get('/menu/{id}/edit', [KasirMenuController::class, 'edit'])->name('menu.edit');
    Route::put('/menu/{id}', [KasirMenuController::class, 'update'])->name('menu.update');
    Route::patch('/menu/{id}/ketersediaan', [KasirMenuController::class, 'toggleAvailability'])->name('menu.toggleAvailability');
    Route::delete('/menu/{id}', [KasirMenuController::class, 'destroy'])->name('menu.destroy');

    // 4. Manajemen Meja & QR
    Route::get('/meja', [KasirTableController::class, 'index'])->name('meja.index');
    Route::post('/meja', [KasirTableController::class, 'store'])->name('meja.store');
    Route::put('/meja/{id}', [KasirTableController::class, 'update'])->name('meja.update');
    Route::patch('/meja/{id}/tipe-pesanan', [KasirTableController::class, 'toggleOrderType'])->name('meja.toggleOrderType');
    Route::patch('/meja/{id}/kosongkan', [KasirTableController::class, 'releaseTable'])->name('meja.release');

    // 5. Transaksi & Riwayat Pesanan (gabungan pembayaran & riwayat)
    Route::get('/transaksi', [KasirPaymentController::class, 'index'])->name('transaksi.index');
    Route::get('/transaksi/{id}', [KasirPaymentController::class, 'show'])->name('transaksi.show');
    Route::patch('/transaksi/{id}/verifikasi', [KasirPaymentController::class, 'verify'])->name('transaksi.verify');
    Route::patch('/transaksi/{id}/tolak', [KasirPaymentController::class, 'reject'])->name('transaksi.reject');
    Route::delete('/transaksi/{id}', [KasirPaymentController::class, 'destroy'])->name('transaksi.destroy');

    // 6. Laporan Penjualan
    Route::get('/laporan', [KasirSalesReportController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export-csv', [KasirSalesReportController::class, 'exportCsv'])->name('laporan.csv');
    Route::get('/laporan/export-pdf', [KasirSalesReportController::class, 'exportPdf'])->name('laporan.pdf');

    // Transaksi langsung kasir (POS lama tetap dipertahankan)
    Route::get('/pos', [KasirController::class, 'index'])->name('pos');
    Route::post('/proses', [KasirController::class, 'prosesPos'])->name('proses');
    Route::get('/selesai/{id}', [KasirController::class, 'selesai'])->name('selesai');
    Route::get('/cetak/{id}', [KasirController::class, 'cetakStruk'])->name('cetak');
});

// RUTE PUBLIK: QR SELF-ORDERING PELANGGAN (Tanpa Login)
Route::post('/order/status/{invoice}/push-subscribe', [SelfOrderController::class, 'storePushSubscription'])->name('order.status.push.subscribe')->middleware('throttle:30,1');
Route::get('/order/status/{invoice}/check', [SelfOrderController::class, 'statusCheck'])->name('order.status.check');
Route::get('/order/status/{invoice}', [SelfOrderController::class, 'status'])->name('order.status');
Route::get('/order/meja-01', [SelfOrderController::class, 'index'])->defaults('meja', 'meja-01')->name('order.meja01');
Route::post('/order/meja-01', [SelfOrderController::class, 'store'])->defaults('meja', 'meja-01')->name('order.meja01.store')->middleware('throttle:15,1');
Route::get('/order/{meja}', [SelfOrderController::class, 'index'])->where('meja', '(?!status$)[a-z0-9\-]+')->name('order.table');
Route::post('/order/{meja}', [SelfOrderController::class, 'store'])->where('meja', '(?!status$)[a-z0-9\-]+')->name('order.table.store')->middleware('throttle:15,1');

// RUTE PUBLIK: TRANSAKSI & STATIS
Route::view('/about', 'about');
Route::view('/checkout', 'checkout');
Route::view('/custom-order', 'custom-order');

Route::post('/api/checkout/shipping-quote', [TransactionController::class, 'shippingQuote'])->name('api.checkout.shipping-quote');
Route::post('/checkout/process', [TransactionController::class, 'processCheckout'])->name('checkout.process')->middleware('throttle:5,1');
Route::get('/checkout/invoice/{invoice}', [TransactionController::class, 'checkoutInvoice'])->name('checkout.invoice');

// Review Routes
Route::get('/review/{invoice}/{product_id}', [ReviewController::class, 'create'])->name('review.create');
Route::post('/review/{invoice}/{product_id}', [ReviewController::class, 'store'])->name('review.store');

Route::post('/checkout/custom/process', [TransactionController::class, 'processCustomCheckout'])->name('checkout.custom.process')->middleware('throttle:5,1');

// Midtrans Webhook Callback
Route::post('/midtrans/callback', [PaymentCallbackController::class, 'receive']);

// RUTE API INTERNAL
Route::get('/api/check-stock/{id}', function ($id) {
    $product = \App\Models\Product::find($id);
    if (!$product) {
        return response()->json(['error' => 'Produk tidak ditemukan'], 404);
    }
    return response()->json([
        'stok' => $product->is_available ? $product->stok : 0,
        'is_available' => (bool) $product->is_available,
    ]);
});
