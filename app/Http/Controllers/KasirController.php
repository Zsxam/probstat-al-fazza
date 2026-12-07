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
            ->get();
        return view('kasir.pos', compact('products'));
    }

    public function prosesPos(Request $request)
    {
        // Validasi dasar input form kasir (khusus pembayaran non-tunai)
        $request->validate([
            'cart_data'      => 'required|string',
            'payment_method' => 'required|string|in:QRIS,Transfer',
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

        $customerData = [
            'user_id' => Auth::id(),
            'customer_name' => 'Pelanggan Toko',
        ];

        $result = $this->checkoutService->processCheckout(
            $cartData,
            $customerData,
            'kasir',
            $request->payment_method,
            0,
            0,
            'pending'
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

        if (!$result['success']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->route('kasir.selesai', $result['transaction']->id)
                        ->with('success', 'Transaksi berhasil disimpan!');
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
}
