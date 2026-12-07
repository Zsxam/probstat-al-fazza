<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\CheckoutService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class QrOrderController extends Controller
{
    protected CheckoutService $checkoutService;

    public function __construct(CheckoutService $checkoutService)
    {
        $this->checkoutService = $checkoutService;
    }

    public function index(Request $request)
    {
        // Sinkronisasi cepat status pembayaran digital yang masih pending langsung dari Midtrans
        $pendingDigital = Transaction::where('order_type', 'qr')
            ->where('payment_status', 'pending')
            ->where('order_status', '!=', 'ditolak')
            ->where('payment_method', '!=', 'Bayar di Kasir')
            ->whereNotNull('snap_token')
            ->latest('id')
            ->take(5)
            ->get();

        foreach ($pendingDigital as $pendingTx) {
            $this->checkoutService->syncMidtransPaymentStatus($pendingTx);
        }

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
            $query->whereMatchesQrSearch((string) $request->search);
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

    public function checkNew()
    {
        $pendingOrders = Transaction::with(['details.product' => function ($q) {
            $q->withTrashed();
        }])
            ->where('order_type', 'qr')
            ->where('order_status', 'baru')
            ->orderBy('id', 'asc')
            ->get();

        $orders = $pendingOrders->map(function (Transaction $tx) {
            $itemsSummary = $tx->details
                ->take(3)
                ->map(fn ($d) => $d->qty . 'x ' . ($d->product->nama ?? 'Produk'))
                ->implode(', ');
            if ($tx->details->count() > 3) {
                $itemsSummary .= ' (+' . ($tx->details->count() - 3) . ' lainnya)';
            }

            return [
                'id' => $tx->id,
                'short_code' => $tx->short_code,
                'invoice_number' => $tx->invoice_number,
                'table_number' => $tx->table_number ?? 'Meja-01',
                'customer_name' => $tx->customer_name,
                'total_formatted' => 'Rp ' . number_format($tx->total_amount, 0, ',', '.'),
                'payment_method' => $tx->payment_method,
                'items_summary' => $itemsSummary,
                'created_time' => $tx->formatted_date,
                'time_short' => $tx->created_at ? $tx->created_at->format('H.i') : '-',
                'url' => route('kasir.qr.index', ['search' => $tx->short_code]),
            ];
        })->values();

        // Sinkronisasi cepat status pembayaran digital yang masih pending langsung dari Midtrans
        $pendingDigital = Transaction::where('order_type', 'qr')
            ->where('payment_status', 'pending')
            ->where('order_status', '!=', 'ditolak')
            ->where('payment_method', '!=', 'Bayar di Kasir')
            ->whereNotNull('snap_token')
            ->latest('id')
            ->take(3)
            ->get();

        foreach ($pendingDigital as $pendingTx) {
            $this->checkoutService->syncMidtransPaymentStatus($pendingTx);
        }

        $paidDigitalOrders = Transaction::where('order_type', 'qr')
            ->where('payment_status', 'success')
            ->where('payment_method', '!=', 'Bayar di Kasir')
            ->where('updated_at', '>=', now()->subMinutes(15))
            ->orderBy('updated_at', 'desc')
            ->take(10)
            ->get()
            ->map(fn (Transaction $tx) => [
                'id' => $tx->id,
                'short_code' => $tx->short_code,
                'table_number' => $tx->table_number ?? 'Meja-01',
                'customer_name' => $tx->customer_name,
                'total_formatted' => 'Rp ' . number_format($tx->total_amount, 0, ',', '.'),
                'payment_method' => $tx->payment_method,
                'paid_time' => $tx->updated_at ? $tx->updated_at->format('H.i') : '-',
                'url' => route('kasir.qr.index', ['search' => $tx->short_code]),
            ])
            ->values();

        return response()->json([
            'latest_id' => $pendingOrders->max('id') ?? 0,
            'pending_count' => $pendingOrders->count(),
            'orders' => $orders,
            'paid_digital_orders' => $paidDigitalOrders,
        ]);
    }

    public function acceptPayment($id)
    {
        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);

        $result = $this->checkoutService->acceptCashierPayment($transaction, Auth::id());
        $updated = $result['transaction'];

        if ($result['status'] === 'rejected') {
            return redirect()->back()->with('error', 'Pesanan yang sudah dibatalkan tidak dapat menerima pembayaran.');
        }

        if ($result['status'] === 'already_paid') {
            return redirect()->back()->with('info', 'Pembayaran pesanan ' . $updated->short_code . ' (' . $updated->invoice_number . ') sudah diterima sebelumnya.');
        }

        $labelPelanggan = $updated->customer_name . ($updated->table_number ? ' (' . $updated->table_number . ')' : '');

        return redirect()->back()->with(
            'success',
            'Pembayaran ' . $labelPelanggan . ' [Kode: ' . $updated->short_code . '] berhasil diterima (Lunas) dan pesanan sekarang sedang Diproses.'
        );
    }

    public function confirm(Request $request, $id)
    {
        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);

        $outcome = DB::transaction(function () use ($transaction) {
            $locked = Transaction::lockForUpdate()->findOrFail($transaction->id);

            if ($locked->order_status === 'ditolak') {
                return ['error' => 'Pesanan yang sudah dibatalkan/ditolak tidak dapat dikonfirmasi.'];
            }

            if ($locked->payment_method === 'Bayar di Kasir' && $locked->payment_status !== 'success') {
                return ['error' => 'Pesanan Bayar di Kasir belum lunas dan tidak dapat diproses sebelum pembayaran diterima.'];
            }

            if ($locked->order_status !== 'baru') {
                return ['already' => true, 'tx' => $locked];
            }

            $locked->update([
                'order_status' => 'dikonfirmasi',
                'user_id' => $locked->user_id ?? Auth::id(),
            ]);

            return ['ok' => true, 'tx' => $locked];
        });

        if (isset($outcome['error'])) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $outcome['error']], 422);
            }
            return redirect()->back()->with('error', $outcome['error']);
        }

        $tx = $outcome['tx'];
        if (!empty($outcome['already'])) {
            return redirect()->back()->with('info', 'Pesanan [' . $tx->invoice_number . '] sudah dikonfirmasi sebelumnya.');
        }

        $labelPelanggan = $tx->customer_name . ($tx->table_number ? ' (' . $tx->table_number . ')' : '');

        return redirect()->back()->with('success', 'Pesanan ' . $labelPelanggan . ' [' . $tx->invoice_number . '] telah Dikonfirmasi.');
    }

    public function reject($id)
    {
        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);

        if ($transaction->payment_status === 'success') {
            return redirect()->back()->with('error', 'Pesanan yang sudah lunas tidak dapat dibatalkan.');
        }

        if ($transaction->order_status === 'selesai') {
            return redirect()->back()->with('error', 'Pesanan yang sudah selesai tidak dapat dibatalkan.');
        }

        if ($transaction->order_status === 'ditolak' || $transaction->payment_status === 'failed') {
            return redirect()->back()->with('info', 'Pesanan [' . $transaction->invoice_number . '] sudah dibatalkan sebelumnya.');
        }

        $cancelled = $this->checkoutService->rejectQrOrder($transaction);
        if (!$cancelled) {
            return redirect()->back()->with('info', 'Pesanan [' . $transaction->invoice_number . '] tidak dapat dibatalkan ulang.');
        }

        $labelPelanggan = $transaction->customer_name . ($transaction->table_number ? ' (' . $transaction->table_number . ')' : '');

        return redirect()->back()->with('success', 'Pesanan ' . $labelPelanggan . ' [' . $transaction->invoice_number . '] telah dibatalkan dan stok produk dikembalikan.');
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'order_status' => 'required|string|in:dikonfirmasi,diproses,siap_disajikan,selesai',
        ]);

        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);
        $nextStatus = $validated['order_status'];

        $outcome = DB::transaction(function () use ($transaction, $nextStatus) {
            $locked = Transaction::lockForUpdate()->findOrFail($transaction->id);

            if ($locked->order_status === 'ditolak' || $locked->payment_status === 'failed') {
                return ['error' => 'Status pesanan yang sudah dibatalkan/ditolak tidak dapat diubah.'];
            }

            // Validasi server: pesanan belum lunas tidak boleh diproses
            if ($locked->payment_status !== 'success') {
                return ['error' => 'Pesanan belum lunas tidak dapat diproses. Silakan terima/verifikasi pembayaran terlebih dahulu.'];
            }

            // Proteksi klik dua kali: tidak memproses ulang status yang sama
            if ($locked->order_status === $nextStatus) {
                return ['already' => true, 'tx' => $locked];
            }

            if ($locked->order_status === 'selesai') {
                return ['error' => 'Pesanan yang sudah selesai tidak dapat diubah kembali.'];
            }

            // Alur maju bertahap untuk Bayar di Kasir setelah lunas (diproses -> siap_disajikan -> selesai)
            if ($locked->payment_method === 'Bayar di Kasir') {
                $allowedNext = [
                    'baru' => ['diproses'],
                    'dikonfirmasi' => ['diproses', 'siap_disajikan'],
                    'diproses' => ['siap_disajikan'],
                    'siap_disajikan' => ['selesai'],
                ];
                $allowed = $allowedNext[$locked->order_status] ?? [];
                if (!in_array($nextStatus, $allowed, true)) {
                    return ['error' => 'Perubahan tahapan tidak valid untuk alur Bayar di Kasir.'];
                }
            }

            $locked->update([
                'order_status' => $nextStatus,
                'user_id' => $locked->user_id ?? Auth::id(),
            ]);

            return ['ok' => true, 'tx' => $locked];
        });

        if (isset($outcome['error'])) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $outcome['error']], 422);
            }
            return redirect()->back()->with('error', $outcome['error']);
        }

        $tx = $outcome['tx'];
        if (!empty($outcome['already'])) {
            return redirect()->back()->with('info', 'Status pesanan [' . $tx->invoice_number . '] sudah berada pada tahap tersebut.');
        }

        app(\App\Services\WebPushService::class)->notifyOrderStatusChanged($tx, $nextStatus);

        $statusMessages = [
            'dikonfirmasi' => 'telah Dikonfirmasi',
            'diproses' => 'sekarang sedang Diproses',
            'siap_disajikan' => 'sekarang sudah Siap Disajikan',
            'selesai' => 'telah Selesai',
        ];

        $labelPelanggan = $tx->customer_name . ($tx->table_number ? ' (' . $tx->table_number . ')' : '');
        $statusText = $statusMessages[$nextStatus] ?? 'diperbarui';

        return redirect()->back()->with('success', 'Pesanan ' . $labelPelanggan . ' [' . $tx->invoice_number . '] ' . $statusText . '.');
    }

    public function verifyPayment($id)
    {
        $transaction = Transaction::where('order_type', 'qr')->findOrFail($id);

        $result = $this->checkoutService->acceptCashierPayment($transaction, Auth::id());
        $updated = $result['transaction'];

        if ($result['status'] === 'rejected') {
            return redirect()->back()->with('error', 'Pembayaran pesanan yang ditolak tidak dapat diverifikasi.');
        }

        if ($result['status'] === 'already_paid') {
            return redirect()->back()->with('info', 'Pembayaran pesanan ini sudah terverifikasi sebelumnya.');
        }

        return redirect()->back()->with('success', 'Pembayaran pesanan ' . $updated->invoice_number . ' berhasil diverifikasi (Lunas).');
    }
}
