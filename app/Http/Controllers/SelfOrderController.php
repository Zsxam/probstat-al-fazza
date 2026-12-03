<?php

namespace App\Http\Controllers;

use App\Http\Requests\SelfOrderRequest;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\CheckoutService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SelfOrderController extends Controller
{
    protected $checkoutService;

    public function __construct(CheckoutService $checkoutService)
    {
        $this->checkoutService = $checkoutService;
    }

    /**
     * Halaman Self-Ordering (Kiosk Layar Sentuh / Scan QR Meja ala McD & Gacoan)
     */
    public function index(Request $request)
    {
        $products = Product::where('stok', '>', 0)
            ->orderBy('kategori', 'asc')
            ->orderBy('nama', 'asc')
            ->get();

        $prefillTable = $request->query('meja', '');

        return view('self-order.index', compact('products', 'prefillTable'));
    }

    /**
     * Proses pemesanan Self-Order (Bayar di Kasir atau QRIS/Midtrans)
     */
    public function process(SelfOrderRequest $request)
    {
        $data = $request->validated();

        $customerData = [
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'] ?? null,
            'dining_option' => $data['dining_option'],
            'table_number' => $data['table_number'] ?? null,
            'notes' => $data['notes'] ?? '-',
        ];

        $result = $this->checkoutService->processSelfOrder(
            $data['items'],
            $customerData,
            $data['payment_choice']
        );

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'error' => $result['message'],
            ], 422);
        }

        $ticketUrl = route('self-order.ticket', [
            'invoice' => $result['invoice'],
            'token' => $result['token'],
        ]);

        return response()->json([
            'success' => true,
            'invoice' => $result['invoice'],
            'queue_number' => $result['queue_number'],
            'token' => $result['token'],
            'snap_token' => $result['snap_token'],
            'payment_choice' => $data['payment_choice'],
            'ticket_url' => $ticketUrl,
        ]);
    }

    /**
     * Halaman Tiket Nomor Antrean Digital Pelanggan
     */
    public function ticket(Request $request, $invoice)
    {
        $transaksi = Transaction::with([
            'details.product' => fn($q) => $q->withTrashed(),
            'statusLogs',
        ])
        ->where('invoice_number', $invoice)
        ->where('order_type', 'self-order')
        ->firstOrFail();

        if ($transaksi->token !== $request->query('token')) {
            abort(403, 'Akses Ditolak: Token tiket tidak valid.');
        }

        return view('self-order.ticket', compact('transaksi'));
    }

    /**
     * Halaman Layar Monitor Antrean Toko (Ala TV McDonald's / Mie Gacoan)
     */
    public function queueDisplay()
    {
        return view('self-order.queue');
    }

    /**
     * API JSON untuk auto-refresh Layar Antrean setiap 5 detik
     */
    public function apiQueueStatus()
    {
        $todayOrders = Transaction::where('order_type', 'self-order')
            ->whereDate('created_at', Carbon::today())
            ->whereNotNull('queue_number')
            ->orderBy('id', 'asc')
            ->get();

        $waitingCash = $todayOrders->filter(fn($tx) => $tx->payment_status === 'pending' && str_contains(strtolower($tx->payment_method ?? ''), 'kasir'))
            ->map(fn($tx) => $this->formatQueueCard($tx))->values();

        $preparing = $todayOrders->filter(fn($tx) => $tx->payment_status === 'success' && in_array($tx->order_status, ['baru', 'diproses']))
            ->map(fn($tx) => $this->formatQueueCard($tx))->values();

        $ready = $todayOrders->filter(fn($tx) => $tx->payment_status === 'success' && $tx->order_status === 'dikirim')
            ->map(fn($tx) => $this->formatQueueCard($tx))->values();

        return response()->json([
            'server_time' => Carbon::now()->format('H:i:s'),
            'date_label' => Carbon::now()->translatedFormat('l, d F Y'),
            'waiting_cash' => $waitingCash,
            'preparing' => $preparing,
            'ready' => $ready,
        ]);
    }

    private function formatQueueCard(Transaction $tx): array
    {
        return [
            'id' => $tx->id,
            'invoice_number' => $tx->invoice_number,
            'queue_number' => $tx->queue_number,
            'customer_name' => $tx->customer_name,
            'dining_option' => $tx->dining_option ?? 'dine-in',
            'table_number' => $tx->table_number,
            'order_status' => $tx->order_status,
            'time' => $tx->created_at ? $tx->created_at->format('H:i') : '-',
        ];
    }
}

