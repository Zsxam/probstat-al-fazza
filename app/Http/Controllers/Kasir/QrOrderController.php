<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\CheckoutService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QrOrderController extends Controller
{
    protected CheckoutService $checkoutService;

    public function __construct(CheckoutService $checkoutService)
    {
        $this->checkoutService = $checkoutService;
    }

    public function index(Request $request)
    {
        $baseQr = Transaction::where('order_type', 'qr');

        $qrBaruCount = (clone $baseQr)->where('order_status', 'baru')->count();
        $qrDiprosesCount = (clone $baseQr)->whereIn('order_status', ['dikonfirmasi', 'diproses', 'siap_disajikan'])->count();
        $qrBelumBayarCount = (clone $baseQr)->where('payment_status', 'pending')->where('order_status', '!=', 'ditolak')->count();
        $qrSelesaiHariIni = (clone $baseQr)
            ->whereDate('created_at', Carbon::today())
            ->where('order_status', 'selesai')
            ->where('payment_status', 'success')
            ->count();

        // Khusus menampilkan pesanan QR masuk & aktif (riwayat lengkap ada di panel Riwayat Pesanan & Transaksi)
        $query = Transaction::with(['details.product' => function ($q) {
            $q->withTrashed();
        }])
            ->where('order_type', 'qr')
            ->where('order_status', '!=', 'ditolak')
            ->where(function ($q) {
                $q->whereIn('order_status', ['baru', 'dikonfirmasi', 'diproses', 'siap_disajikan'])
                    ->orWhere('payment_status', 'pending');
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', '%' . $search . '%')
                    ->orWhere('table_number', 'like', '%' . $search . '%')
                    ->orWhere('customer_name', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('order_status')) {
            $query->where('order_status', $request->order_status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('created_at', $request->tanggal);
        }

        $pesananQr = $query->latest()->paginate(10)->withQueryString();

        return view('kasir.pesanan_qr', compact(
            'pesananQr',
            'qrBaruCount',
            'qrDiprosesCount',
            'qrBelumBayarCount',
            'qrSelesaiHariIni'
        ));
    }

    public function confirm($id)
    {
        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);

        if ($transaction->order_status === 'ditolak') {
            return redirect()->back()->with('error', 'Pesanan yang sudah ditolak tidak dapat dikonfirmasi.');
        }

        if ($transaction->order_status === 'baru') {
            $transaction->update([
                'order_status' => 'dikonfirmasi',
                'user_id' => $transaction->user_id ?? Auth::id(),
            ]);
        }

        $labelPelanggan = $transaction->customer_name . ($transaction->table_number ? ' (' . $transaction->table_number . ')' : '');

        return redirect()->back()->with('success', 'Pesanan ' . $labelPelanggan . ' [' . $transaction->invoice_number . '] telah Dikonfirmasi.');
    }

    public function reject($id)
    {
        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);

        if ($transaction->order_status === 'selesai') {
            return redirect()->back()->with('error', 'Pesanan yang sudah selesai tidak dapat ditolak.');
        }

        if ($transaction->order_status === 'ditolak') {
            return redirect()->back()->with('error', 'Pesanan sudah berstatus ditolak.');
        }

        $this->checkoutService->rejectQrOrder($transaction);

        $labelPelanggan = $transaction->customer_name . ($transaction->table_number ? ' (' . $transaction->table_number . ')' : '');

        return redirect()->back()->with('success', 'Pesanan ' . $labelPelanggan . ' [' . $transaction->invoice_number . '] telah Ditolak dan stok produk dikembalikan.');
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'order_status' => 'required|string|in:dikonfirmasi,diproses,siap_disajikan,selesai',
        ]);

        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);

        if ($transaction->order_status === 'ditolak') {
            return redirect()->back()->with('error', 'Status pesanan yang ditolak tidak dapat diubah.');
        }

        $transaction->update([
            'order_status' => $validated['order_status'],
            'user_id' => $transaction->user_id ?? Auth::id(),
        ]);

        $statusMessages = [
            'dikonfirmasi' => 'telah Dikonfirmasi',
            'diproses' => 'sekarang sedang Diproses',
            'siap_disajikan' => 'sekarang sudah Siap Disajikan',
            'selesai' => 'telah Selesai',
        ];

        $labelPelanggan = $transaction->customer_name . ($transaction->table_number ? ' (' . $transaction->table_number . ')' : '');
        $statusText = $statusMessages[$validated['order_status']] ?? 'diperbarui';

        return redirect()->back()->with('success', 'Pesanan ' . $labelPelanggan . ' [' . $transaction->invoice_number . '] ' . $statusText . '.');
    }

    public function verifyPayment($id)
    {
        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);

        if ($transaction->order_status === 'ditolak') {
            return redirect()->back()->with('error', 'Pembayaran pesanan yang ditolak tidak dapat diverifikasi.');
        }

        if ($transaction->payment_status === 'success') {
            return redirect()->back()->with('success', 'Pembayaran pesanan ini sudah terverifikasi sebelumnya.');
        }

        $transaction->update([
            'payment_status' => 'success',
            'amount_paid' => $transaction->total_amount,
            'user_id' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'Pembayaran pesanan ' . $transaction->invoice_number . ' berhasil diverifikasi (Lunas).');
    }
}
