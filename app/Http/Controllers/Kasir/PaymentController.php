<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    protected CheckoutService $checkoutService;

    public function __construct(CheckoutService $checkoutService)
    {
        $this->checkoutService = $checkoutService;
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'semua');
        if (!in_array($tab, ['semua', 'pending', 'success', 'failed'], true)) {
            $tab = 'semua';
        }

        // Khusus transaksi & riwayat Pesanan QR di kasir (Online & Custom Cake dikelola di Dashboard Admin)
        $qrBase = Transaction::where('order_type', 'qr');

        $countPending = (clone $qrBase)->where('payment_status', 'pending')
            ->where('order_status', '!=', 'ditolak')
            ->count();
        $nominalPending = (clone $qrBase)->where('payment_status', 'pending')
            ->where('order_status', '!=', 'ditolak')
            ->sum('total_amount');

        $countSuccess = (clone $qrBase)->where('payment_status', 'success')->count();
        $nominalSuccess = (clone $qrBase)->where('payment_status', 'success')->sum('total_amount');

        $countFailed = (clone $qrBase)->where(function ($q) {
            $q->where('payment_status', 'failed')
                ->orWhere('order_status', 'ditolak');
        })->count();

        $query = Transaction::with(['details.product' => function ($q) {
            $q->withTrashed();
        }])->where('order_type', 'qr');

        if ($tab === 'pending') {
            $query->where('payment_status', 'pending')->where('order_status', '!=', 'ditolak');
        } elseif ($tab === 'success') {
            $query->where('payment_status', 'success');
        } elseif ($tab === 'failed') {
            $query->where(function ($q) {
                $q->where('payment_status', 'failed')
                    ->orWhere('order_status', 'ditolak');
            });
        }

        if ($request->filled('search')) {
            $query->whereMatchesQrSearch((string) $request->search);
        }

        if ($request->filled('metode')) {
            $query->where('payment_method', 'like', '%' . $request->metode . '%');
        }

        if ($request->filled('order_status')) {
            $query->where('order_status', $request->order_status);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [
                $request->start_date . ' 00:00:00',
                $request->end_date . ' 23:59:59',
            ]);
        } elseif ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $transactions = $query->latest()->paginate(12)->withQueryString();

        return view('kasir.transaksi.index', compact(
            'transactions',
            'tab',
            'countPending',
            'nominalPending',
            'countSuccess',
            'nominalSuccess',
            'countFailed'
        ));
    }

    public function show($id)
    {
        $transaksi = Transaction::with(['details.product' => function ($q) {
            $q->withTrashed();
        }])
            ->where('order_type', 'qr')
            ->findOrFail($id);

        $kasirVerifier = $transaksi->user_id ? User::find($transaksi->user_id) : null;

        return view('kasir.transaksi.show', compact('transaksi', 'kasirVerifier'));
    }

    public function verify($id)
    {
        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);

        $result = $this->checkoutService->acceptCashierPayment($transaction, Auth::id());
        $updated = $result['transaction'];

        if ($result['status'] === 'rejected') {
            return redirect()->back()->with('error', 'Transaksi yang sudah dibatalkan/ditolak tidak dapat diverifikasi.');
        }

        if ($result['status'] === 'already_paid') {
            return redirect()->back()->with('info', 'Transaksi ' . $updated->invoice_number . ' sudah lunas sebelumnya.');
        }

        if ($updated->payment_method === 'Bayar di Kasir') {
            return redirect()->back()->with('success', 'Pembayaran ' . $updated->short_code . ' (' . $updated->invoice_number . ') diterima (Lunas) dan pesanan sedang Diproses.');
        }

        return redirect()->back()->with('success', 'Pembayaran transaksi ' . $updated->invoice_number . ' berhasil diverifikasi (Lunas).');
    }

    public function reject($id)
    {
        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);

        if ($transaction->payment_status === 'success') {
            return redirect()->back()->with('error', 'Transaksi yang sudah lunas tidak dapat dibatalkan.');
        }

        if ($transaction->order_status === 'ditolak' || $transaction->payment_status === 'failed') {
            return redirect()->back()->with('info', 'Transaksi ' . $transaction->invoice_number . ' sudah dibatalkan sebelumnya.');
        }

        $cancelled = $this->checkoutService->rejectQrOrder($transaction);
        if (!$cancelled) {
            return redirect()->back()->with('info', 'Transaksi ' . $transaction->invoice_number . ' tidak dapat dibatalkan ulang.');
        }

        return redirect()->back()->with('success', 'Transaksi ' . $transaction->invoice_number . ' dibatalkan dan stok produk telah dikembalikan.');
    }

    public function destroy($id)
    {
        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);

        if ($transaction->order_status !== 'ditolak' && $transaction->payment_status !== 'failed') {
            return redirect()->back()->with('error', 'Hanya riwayat transaksi yang ditolak yang dapat dihapus.');
        }

        $invoice = $transaction->invoice_number;

        DB::transaction(function () use ($transaction) {
            $transaction->pushSubscriptions()->delete();
            $transaction->details()->delete();
            $transaction->delete();
        });

        return redirect()->route('kasir.transaksi.index', ['tab' => 'failed'])
            ->with('success', 'Riwayat transaksi ' . $invoice . ' berhasil dihapus.');
    }
}
