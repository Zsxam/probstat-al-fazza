<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Services\CheckoutService;
use Illuminate\Http\Request;

class SelfOrderController extends Controller
{
    protected CheckoutService $checkoutService;

    public function __construct(CheckoutService $checkoutService)
    {
        $this->checkoutService = $checkoutService;
    }

    /**
     * Normalisasi slug URL seperti "meja-01" menjadi label header "Meja-01".
     */
    private function formatTableLabel(string $mejaSlug): array
    {
        if (!preg_match('/^meja-([0-9]{1,3})$/i', $mejaSlug, $matches)) {
            abort(404);
        }

        $num = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
        $slug = 'meja-' . $num;
        $label = 'Meja-' . $num;

        return [$slug, $label];
    }

    public function index(string $meja = 'meja-01')
    {
        [$tableSlug, $tableNumber] = $this->formatTableLabel($meja);
        $products = Product::where('stok', '>', 0)->get();

        return view('order.self_order', compact('products', 'tableNumber', 'tableSlug'));
    }

    public function store(Request $request, string $meja = 'meja-01')
    {
        [, $tableNumber] = $this->formatTableLabel($meja);

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'payment_method' => 'required|string|in:Bayar di Kasir,QRIS (Midtrans),Transfer (Midtrans)',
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

        // Menggabungkan duplikat ID produk di keranjang agar validasi stok akurat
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
            $tableNumber,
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
        $statusUrl = route('order.status', [
            'invoice' => $transaction->invoice_number,
            'token' => $transaction->token,
        ]);

        return response()->json([
            'success' => true,
            'invoice_number' => $transaction->invoice_number,
            'table_number' => $transaction->table_number,
            'payment_method' => $transaction->payment_method,
            'snap_token' => $result['snap_token'],
            'redirect_url' => $statusUrl,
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

        $tableSlug = strtolower(str_replace(' ', '-', $transaksi->table_number ?? 'meja-01'));

        return view('order.status', compact('transaksi', 'tableSlug'));
    }
}
