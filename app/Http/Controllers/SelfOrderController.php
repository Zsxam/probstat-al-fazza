<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\CheckoutService;
use App\Services\WebPushService;
use Illuminate\Http\Request;

class SelfOrderController extends Controller
{
    protected CheckoutService $checkoutService;

    public function __construct(CheckoutService $checkoutService)
    {
        $this->checkoutService = $checkoutService;
    }

    /**
     * Resolusi data meja berdasarkan slug di database atau pola standar meja-XX.
     */
    private function resolveDiningTable(string $mejaSlug): DiningTable
    {
        $normalizedSlug = strtolower(trim($mejaSlug));
        $table = DiningTable::where('slug', $normalizedSlug)->first();

        if (!$table && preg_match('/^meja-([0-9]{1,3})$/i', $normalizedSlug, $matches)) {
            $num = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
            $slug = 'meja-' . $num;
            $label = 'Meja-' . $num;

            $table = DiningTable::firstOrCreate(
                ['slug' => $slug],
                [
                    'nomor_meja' => $label,
                    'kapasitas' => 4,
                    'lokasi' => 'Area Utama',
                    'status' => 'tersedia',
                ]
            );
        }

        if (!$table) {
            abort(404, 'Meja tidak ditemukan.');
        }

        return $table;
    }

    public function index(string $meja = 'meja-01')
    {
        $diningTable = $this->resolveDiningTable($meja);
        $tableSlug = $diningTable->slug;
        $tableNumber = $diningTable->nomor_meja;

        if ($diningTable->status === 'nonaktif') {
            abort(403, 'Mohon maaf, ' . $tableNumber . ' sedang tidak aktif untuk pemesanan mandiri.');
        }

        $products = Product::where('stok', '>', 0)
            ->where('is_available', true)
            ->get();

        return view('order.self_order', compact('products', 'tableNumber', 'tableSlug', 'diningTable'));
    }

    public function store(Request $request, string $meja = 'meja-01')
    {
        $diningTable = $this->resolveDiningTable($meja);

        if ($diningTable->status === 'nonaktif') {
            return response()->json([
                'success' => false,
                'error' => 'Meja ini sedang tidak aktif untuk pemesanan.',
            ], 422);
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'payment_method' => 'required|string|in:QRIS (Midtrans),Transfer (Midtrans)',
            'customer_name' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:200',
        ], [
            'items.required' => 'Keranjang pesanan tidak boleh kosong.',
            'items.min' => 'Pilih minimal 1 produk untuk memesan.',
            'items.*.id.exists' => 'Salah satu produk tidak ditemukan.',
            'items.*.qty.min' => 'Jumlah produk minimal 1 pcs.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
        ]);

        $mergedItems = [];
        foreach ($validated['items'] as $item) {
            $pid = (int) $item['id'];
            if (!isset($mergedItems[$pid])) {
                $mergedItems[$pid] = ['id' => $pid, 'qty' => 0];
            }
            $mergedItems[$pid]['qty'] += (int) $item['qty'];
        }

        $result = $this->checkoutService->processQrOrder(
            array_values($mergedItems),
            $diningTable->nomor_meja,
            $validated['payment_method'],
            $validated['customer_name'] ?? null,
            $validated['notes'] ?? null
        );

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'error' => $result['message'],
            ], 422);
        }

        $transaction = $result['transaction'];
        $diningTable->update([
            'status' => 'terisi',
            'tipe_pesanan' => 'qr',
        ]);
        $statusUrl = route('order.status', [
            'invoice' => $transaction->invoice_number,
            'token' => $transaction->token,
        ]);
        $checkUrl = route('order.status.check', [
            'invoice' => $transaction->invoice_number,
            'token' => $transaction->token,
        ]);

        return response()->json([
            'success' => true,
            'invoice_number' => $transaction->invoice_number,
            'short_code' => $transaction->short_code,
            'customer_name' => $transaction->customer_name,
            'table_number' => $transaction->table_number,
            'payment_method' => $transaction->payment_method,
            'snap_token' => $result['snap_token'],
            'redirect_url' => $statusUrl,
            'check_url' => $checkUrl,
        ]);
    }

    public function status(Request $request, string $invoice)
    {
        $transaksi = Transaction::with(['details.product' => function ($q) {
            $q->withTrashed();
        }])
            ->where('invoice_number', $invoice)
            ->where('order_type', 'qr')
            ->firstOrFail();

        $providedToken = (string) $request->query('token', '');
        if (!$transaksi->token || !hash_equals($transaksi->token, $providedToken)) {
            abort(403, 'Akses Ditolak: Token pesanan tidak valid.');
        }

        $transaksi = $this->checkoutService->syncMidtransPaymentStatus($transaksi);

        $linkedTable = DiningTable::where('nomor_meja', $transaksi->table_number)->first();
        $tableSlug = $linkedTable?->slug ?? strtolower(str_replace(' ', '-', $transaksi->table_number ?? 'meja-01'));
        $vapidPublicKey = app(WebPushService::class)->getPublicKey();

        return view('order.status', compact('transaksi', 'tableSlug', 'vapidPublicKey'));
    }

    public function storePushSubscription(Request $request, string $invoice, WebPushService $webPushService)
    {
        $transaksi = Transaction::where('invoice_number', $invoice)
            ->where('order_type', 'qr')
            ->firstOrFail();

        $providedToken = (string) ($request->query('token') ?: $request->input('token', ''));
        if (!$transaksi->token || !hash_equals($transaksi->token, $providedToken)) {
            return response()->json(['success' => false, 'error' => 'Token pesanan tidak valid.'], 403);
        }

        $validated = $request->validate([
            'endpoint' => 'required|url|max:2000',
            'keys' => 'required|array',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
            'contentEncoding' => 'nullable|string|max:32',
        ]);

        $webPushService->saveSubscriptionForOrder($transaksi, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi untuk pesanan ini berhasil diaktifkan.',
        ]);
    }

    public function statusCheck(Request $request, string $invoice)
    {
        $transaksi = Transaction::where('invoice_number', $invoice)
            ->where('order_type', 'qr')
            ->firstOrFail();

        $providedToken = (string) $request->query('token', '');
        if (!$transaksi->token || !hash_equals($transaksi->token, $providedToken)) {
            return response()->json(['error' => 'Token tidak valid'], 403);
        }

        $transaksi = $this->checkoutService->syncMidtransPaymentStatus($transaksi);

        $isBayarDiKasir = $transaksi->payment_method === 'Bayar di Kasir';

        $statusMessages = [
            'baru' => $isBayarDiKasir ? 'Menunggu pembayaran di kasir' : 'Pesanan Anda telah diterima',
            'dikonfirmasi' => 'Pesanan Anda telah Dikonfirmasi oleh kasir',
            'diproses' => $isBayarDiKasir && $transaksi->payment_status === 'success'
                ? 'Pembayaran diterima! Pesanan Anda sedang Diproses'
                : 'Pesanan Anda sedang Diproses',
            'siap_disajikan' => 'Pesanan Anda sudah Siap Disajikan',
            'selesai' => 'Pesanan Anda telah Selesai',
            'ditolak' => 'Mohon maaf, pesanan Anda Dibatalkan oleh kasir',
        ];

        return response()->json([
            'order_status' => $transaksi->order_status,
            'payment_status' => $transaksi->payment_status,
            'message' => $statusMessages[$transaksi->order_status] ?? 'Status pesanan diperbarui',
        ]);
    }
}
