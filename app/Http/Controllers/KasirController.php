<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\CheckoutService;
use Illuminate\Support\Facades\Auth;

class KasirController extends Controller
{
    protected $checkoutService;

    public function __construct(CheckoutService $checkoutService)
    {
        $this->checkoutService = $checkoutService;
    }

    public function index()
    {
        $products = Product::where('stok', '>', 0)
            ->where('is_available', true)
            ->orderBy('nama')
            ->get();

        $tables = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('dining_tables')) {
            $tables = \App\Models\DiningTable::withCount(['activeOrders as active_orders_count'])
                ->where('status', '!=', 'nonaktif')
                ->orderBy('nomor_meja')
                ->get();
        }

        return view('kasir.pos', compact('products', 'tables'));
    }

    public function prosesPos(Request $request)
    {
        // Validasi input form Pesanan non QR (khusus pembayaran Tunai di Kasir, tanpa pembayaran digital)
        $request->validate([
            'cart_data'      => 'required|string',
            'payment_method' => 'nullable|string|in:Cash,Tunai',
            'amount_paid'    => 'required|numeric|min:0',
            'table_number'   => 'nullable|string|max:50',
            'customer_name'  => 'nullable|string|max:100',
        ], [
            'payment_method.in' => 'Pesanan non QR hanya melayani pembayaran Tunai di Kasir.',
            'amount_paid.required' => 'Nominal uang diterima wajib diisi.',
        ]);

        $cartData = json_decode($request->cart_data, true);

        // Cek apakah JSON valid dan tidak kosong
        if (!is_array($cartData) || count($cartData) === 0) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'error' => 'Data keranjang tidak valid atau kosong. Silakan tambahkan produk terlebih dahulu.'
                ], 422);
            }
            return redirect()->back()->with('error', 'Data keranjang tidak valid atau kosong. Silakan tambahkan produk terlebih dahulu.');
        }

        // Hitung total resmi dari harga server untuk validasi uang tunai & kembalian
        $productIds = collect($cartData)->pluck('id')->filter()->unique()->values()->all();
        $productsMap = Product::whereIn('id', $productIds)->get()->keyBy('id');
        $expectedTotal = 0;
        foreach ($cartData as $cItem) {
            $prod = isset($cItem['id']) ? ($productsMap[$cItem['id']] ?? null) : null;
            if ($prod) {
                $qty = (int) ($cItem['quantity'] ?? $cItem['qty'] ?? 1);
                $expectedTotal += ((int) $prod->harga) * max(1, $qty);
            }
        }

        $amountPaid = (int) round((float) $request->amount_paid);
        if ($amountPaid < $expectedTotal) {
            $msg = 'Uang diterima (Rp ' . number_format($amountPaid, 0, ',', '.') . ') kurang dari total tagihan (Rp ' . number_format($expectedTotal, 0, ',', '.') . ').';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $changeAmount = $amountPaid - $expectedTotal;

        $selectedTable = null;
        if ($request->filled('table_number') && \Illuminate\Support\Facades\Schema::hasTable('dining_tables')) {
            $tableNumReq = trim((string) $request->table_number);
            if ($tableNumReq !== '') {
                $selectedTable = \App\Models\DiningTable::withCount(['activeOrders as active_orders_count'])
                    ->where('nomor_meja', $tableNumReq)
                    ->first();

                if (!$selectedTable || $selectedTable->status === 'nonaktif' || $selectedTable->status === 'terisi' || ($selectedTable->active_orders_count ?? 0) > 0) {
                    $msg = "Meja {$tableNumReq} sedang terisi atau tidak tersedia. Silakan pilih meja lain.";
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json(['error' => $msg], 422);
                    }
                    return redirect()->back()->with('error', $msg);
                }
            }
        }

        $finalCustomerName = trim((string) ($request->customer_name ?? '')) !== ''
            ? trim((string) $request->customer_name)
            : 'Pelanggan Toko';

        $customerData = [
            'user_id' => Auth::id(),
            'customer_name' => $finalCustomerName,
        ];

        $result = $this->checkoutService->processCheckout(
            $cartData,
            $customerData,
            'kasir',
            'Cash',
            $amountPaid,
            $changeAmount,
            'success'
        );

        if ($result['success'] && isset($result['transaction'])) {
            $updates = ['order_status' => 'diproses'];
            if ($request->filled('table_number')) {
                $tableNum = trim((string) $request->table_number);
                if ($tableNum !== '') {
                    $updates['table_number'] = $tableNum;
                    $updates['delivery_address'] = 'Makan di Tempat (' . $tableNum . ')';
                    if ($selectedTable) {
                        $selectedTable->update([
                            'status' => 'terisi',
                            'tipe_pesanan' => 'non_qr',
                        ]);
                    }
                }
            }
            $result['transaction']->update($updates);
        }

        if ($request->ajax() || $request->wantsJson()) {
            if (!$result['success']) {
                return response()->json(['error' => $result['message']], 500);
            }
            return response()->json([
                'success' => true,
                'transaction_id' => $result['transaction']->id,
                'redirect_url' => route('kasir.selesai', $result['transaction']->id),
            ]);
        }

        if (!$result['success']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->route('kasir.selesai', $result['transaction']->id)
                        ->with('success', 'Transaksi tunai berhasil disimpan!');
    }

    public function selesai($id)
    {
        $transaksi = Transaction::with(['details.product' => function ($q) {
            $q->withTrashed();
        }])->findOrFail($id);

        if ($transaksi->payment_status === 'pending' && !empty($transaksi->snap_token)) {
            $transaksi = $this->checkoutService->syncMidtransStatus($transaksi);
        }

        return view('kasir.selesai', compact('transaksi'));
    }

    public function cetakStruk($id)
    {
        $transaksi = Transaction::with(['details.product' => function ($q) {
            $q->withTrashed();
        }])->findOrFail($id);
        
        // Menghitung tinggi kertas secara dinamis berdasarkan jumlah produk
        $baseHeight = 270;
        $itemHeight = 35; 
        $totalItems = $transaksi->details->count();
        
        $dynamicHeight = $baseHeight + ($totalItems * $itemHeight);
        
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('kasir.struk_pdf', compact('transaksi'));
        $pdf->setPaper([0, 0, 226, $dynamicHeight], 'portrait'); 
        
        return $pdf->stream('Struk_Pembayaran_' . $transaksi->invoice_number . '.pdf');
    }

    /**
     * Panel pengelolaan Pesanan non QR (tampilan & alur kelola sama seperti Pesanan QR).
     */
    public function nonQrIndex(Request $request)
    {
        $baseNonQr = Transaction::where('order_type', 'kasir');

        $nonQrDiprosesCount = (clone $baseNonQr)->where('order_status', 'diproses')->count();
        $nonQrSiapCount = (clone $baseNonQr)->where('order_status', 'siap_disajikan')->count();
        $nonQrAktifCount = (clone $baseNonQr)->whereIn('order_status', ['baru', 'dikonfirmasi', 'diproses', 'siap_disajikan'])->count();
        $nonQrSelesaiHariIni = (clone $baseNonQr)
            ->whereDate('created_at', \Carbon\Carbon::today())
            ->where('order_status', 'selesai')
            ->where('payment_status', 'success')
            ->count();

        $query = Transaction::with(['details.product' => function ($q) {
            $q->withTrashed();
        }])
            ->where('order_type', 'kasir')
            ->where('order_status', '!=', 'ditolak');

        if ($request->filled('order_status')) {
            $query->where('order_status', $request->order_status);
        } else {
            // Tampilkan pesanan aktif terlebih dahulu, atau yang selesai hari ini
            $query->where(function ($q) {
                $q->whereIn('order_status', ['baru', 'dikonfirmasi', 'diproses', 'siap_disajikan'])
                    ->orWhere(function ($sub) {
                        $sub->where('order_status', 'selesai')
                            ->whereDate('created_at', \Carbon\Carbon::today());
                    });
            });
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', '%' . $search . '%')
                    ->orWhere('customer_name', 'like', '%' . $search . '%')
                    ->orWhere('table_number', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('created_at', $request->tanggal);
        }

        $pesananNonQr = $query
            ->orderByRaw("CASE WHEN order_status = 'selesai' THEN 1 ELSE 0 END ASC")
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('kasir.pesanan_non_qr', compact(
            'pesananNonQr',
            'nonQrAktifCount',
            'nonQrDiprosesCount',
            'nonQrSiapCount',
            'nonQrSelesaiHariIni'
        ));
    }

    public function nonQrUpdateStatus(Request $request, $id)
    {
        $request->validate([
            'order_status' => 'required|string|in:diproses,siap_disajikan,selesai',
        ]);

        $tx = Transaction::where('order_type', 'kasir')->findOrFail($id);
        if ($tx->order_status === 'ditolak') {
            return redirect()->back()->with('error', 'Pesanan yang sudah dibatalkan tidak dapat diubah.');
        }

        $tx->update(['order_status' => $request->order_status]);

        return redirect()->route('kasir.nonqr.index')->with('success', 'Status pesanan ' . $tx->invoice_number . ' diperbarui menjadi ' . ucfirst(str_replace('_', ' ', $request->order_status)) . '.');
    }

    public function nonQrReject($id)
    {
        $tx = Transaction::with('details')->where('order_type', 'kasir')->findOrFail($id);
        if ($tx->order_status === 'ditolak' || $tx->order_status === 'selesai') {
            return redirect()->back()->with('error', 'Pesanan ini tidak dapat dibatalkan.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($tx) {
            foreach ($tx->details as $detail) {
                $product = Product::where('id', $detail->product_id)->lockForUpdate()->first();
                if ($product) {
                    $product->increment('stok', $detail->qty);
                    \App\Models\InventoryLog::create([
                        'product_id' => $product->id,
                        'tipe' => 'masuk',
                        'jumlah' => $detail->qty,
                        'keterangan' => 'Pengembalian Stok - Pesanan non QR Dibatalkan (' . $tx->invoice_number . ')',
                    ]);
                }
            }
            $tx->update([
                'order_status' => 'ditolak',
                'payment_status' => 'failed',
            ]);
        });

        return redirect()->route('kasir.nonqr.index')->with('success', 'Pesanan ' . $tx->invoice_number . ' dibatalkan dan stok produk telah dikembalikan.');
    }
}
