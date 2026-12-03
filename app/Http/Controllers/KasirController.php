<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\OrderStatusLog;
use App\Services\CheckoutService;
use Carbon\Carbon;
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
        $products = Product::where('stok', '>', 0)->get();
        $pendingSelfOrderCount = Transaction::where('order_type', 'self-order')
            ->whereDate('created_at', Carbon::today())
            ->where('payment_status', 'pending')
            ->count();

        return view('kasir.pos', compact('products', 'pendingSelfOrderCount'));
    }

    public function prosesPos(Request $request)
    {
        // Validasi dasar input form kasir
        $request->validate([
            'cart_data'      => 'required|string',
            'payment_method' => 'required|string|in:Cash,QRIS,Transfer',
            'amount_paid'    => 'required|numeric|min:0',
            'change_amount'  => 'required|numeric|min:0',
        ]);

        $cartData = json_decode($request->cart_data, true);

        // Cek apakah JSON valid dan tidak kosong
        if (!is_array($cartData) || count($cartData) === 0) {
            return redirect()->back()->with('error', 'Data keranjang tidak valid atau kosong. Silakan tambahkan produk terlebih dahulu.');
        }

        $customerData = [
            'user_id' => Auth::id(),
            'customer_name' => 'Pelanggan Toko',
        ];

        $paymentStatus = ($request->payment_method === 'Cash') ? 'success' : 'pending';

        $result = $this->checkoutService->processCheckout(
            $cartData,
            $customerData,
            'kasir',
            $request->payment_method,
            $request->amount_paid,
            $request->change_amount,
            $paymentStatus
        );

        // Request Midtrans
        if ($request->ajax() || $request->wantsJson()) {
            if (!$result['success']) {
                return response()->json(['error' => $result['message']], 500);
            }
            return response()->json([
                'snap_token' => $result['snap_token'],
                'transaction_id' => $result['transaction']->id
            ]);
        }

        // Request Cash
        if (!$result['success']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->route('kasir.selesai', $result['transaction']->id)
                        ->with('success', 'Transaksi berhasil disimpan!'); 
    }

    /**
     * Daftar pesanan Self-Order hari ini untuk panel Kasir (auto-polling JSON)
     */
    public function selfOrdersJson()
    {
        $orders = Transaction::with(['details.product' => fn($q) => $q->withTrashed()])
            ->where('order_type', 'self-order')
            ->whereDate('created_at', Carbon::today())
            ->whereIn('payment_status', ['pending', 'success'])
            ->where('order_status', '!=', 'selesai')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'invoice_number' => $tx->invoice_number,
                    'queue_number' => $tx->queue_number,
                    'customer_name' => $tx->customer_name,
                    'dining_option' => $tx->dining_option ?? 'dine-in',
                    'table_number' => $tx->table_number,
                    'payment_status' => $tx->payment_status,
                    'payment_method' => $tx->payment_method,
                    'order_status' => $tx->order_status,
                    'total_amount' => $tx->total_amount,
                    'notes' => $tx->notes,
                    'time' => $tx->created_at ? $tx->created_at->format('H:i') : '-',
                    'items' => $tx->details->map(fn($d) => [
                        'nama' => $d->product->nama ?? 'Produk Dihapus',
                        'qty' => $d->qty,
                        'subtotal' => $d->subtotal,
                    ])->values(),
                ];
            });

        return response()->json([
            'pending_payment' => $orders->where('payment_status', 'pending')->values(),
            'active_queue' => $orders->where('payment_status', 'success')->values(),
        ]);
    }

    /**
     * Kasir mengonfirmasi pembayaran tunai dari Self-Order
     */
    public function paySelfOrder(Request $request, $id)
    {
        $request->validate([
            'amount_paid' => 'required|numeric|min:0',
        ]);

        $transaction = Transaction::findOrFail($id);
        $result = $this->checkoutService->confirmSelfOrderCashPayment(
            $transaction,
            (int) $request->amount_paid,
            (int) Auth::id()
        );

        if (!$result['success']) {
            return response()->json(['success' => false, 'message' => $result['message']], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'receipt_url' => route('kasir.selesai', $result['transaction']->id),
        ]);
    }

    /**
     * Kasir membatalkan pesanan Self-Order yang belum dibayar
     */
    public function cancelSelfOrder($id)
    {
        $transaction = Transaction::where('id', $id)
            ->where('order_type', 'self-order')
            ->where('payment_status', 'pending')
            ->firstOrFail();

        $transaction->update(['payment_status' => 'failed']);

        OrderStatusLog::create([
            'transaction_id' => $transaction->id,
            'status' => 'gagal',
            'title' => 'Pesanan Mandiri Dibatalkan di Kasir',
            'description' => 'Pesanan antrean ' . $transaction->queue_number . ' dibatalkan oleh kasir.',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan ' . $transaction->queue_number . ' berhasil dibatalkan.',
        ]);
    }

    /**
     * Kasir/Counter memanggil nomor antrean ("Siap Diambil") atau menandai "Selesai"
     */
    public function updateSelfOrderStatus(Request $request, $id)
    {
        $request->validate([
            'order_status' => 'required|in:diproses,dikirim,selesai',
        ]);

        $transaction = Transaction::where('id', $id)
            ->where('order_type', 'self-order')
            ->where('payment_status', 'success')
            ->firstOrFail();

        $newStatus = $request->order_status;
        $transaction->update(['order_status' => $newStatus]);

        $logMeta = match ($newStatus) {
            'diproses' => ['Sedang Disiapkan di Dapur', 'Pesanan antrean ' . $transaction->queue_number . ' sedang disiapkan.'],
            'dikirim' => ['Pesanan Siap Diambil!', 'Nomor antrean ' . $transaction->queue_number . ' telah dipanggil dan siap diambil di counter.'],
            'selesai' => ['Pesanan Selesai', 'Pesanan antrean ' . $transaction->queue_number . ' sudah diambil oleh pelanggan.'],
        };

        OrderStatusLog::create([
            'transaction_id' => $transaction->id,
            'status' => $newStatus,
            'title' => $logMeta[0],
            'description' => $logMeta[1],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status antrean ' . $transaction->queue_number . ' diperbarui!',
            'order_status' => $newStatus,
        ]);
    }

    public function selesai($id)
    {
        $transaksi = Transaction::with(['details.product' => function ($q) {
            $q->withTrashed();
        }])->findOrFail($id);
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
}
