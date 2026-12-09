<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\CheckoutService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    // Default koordinat tujuan demo (sekitar UPI Cibiru / Bandung Timur) jika pelanggan tidak pin peta saat checkout
    private const DEFAULT_DEST_LAT = -6.9398000;
    private const DEFAULT_DEST_LNG = 107.7252000;

    public function index(Request $request)
    {
        $query = trim((string) $request->query('invoice', ''));
        $transaction = null;
        $notFound = false;

        if ($query !== '') {
            $transaction = $this->findTransactionByCode($query);
            if (!$transaction) {
                $notFound = true;
            } elseif ($transaction->payment_status === 'pending' && !empty($transaction->snap_token)) {
                $transaction = app(CheckoutService::class)->syncMidtransStatus($transaction);
                $transaction->load(['details.product' => fn ($q) => $q->withTrashed(), 'statusLogs']);
            }
        }

        $storeCoords = [
            'lat' => CheckoutService::STORE_LAT,
            'lng' => CheckoutService::STORE_LNG,
            'name' => 'Al-Fazza Bakery',
            'address' => 'Jl. Edelweis III No.16 blok J2',
        ];

        $trackingPayload = $transaction ? $this->formatTrackingPayload($transaction) : null;
        $existingReviews = $transaction
            ? \App\Models\Review::where('transaction_id', $transaction->id)->get()->keyBy('product_id')
            : collect();
        $vapidPublicKey = app(\App\Services\WebPushService::class)->getPublicKey();

        return view('tracking.index', compact('query', 'transaction', 'notFound', 'storeCoords', 'trackingPayload', 'existingReviews', 'vapidPublicKey'));
    }

    public function storeReview(Request $request, string $invoice)
    {
        $transaction = Transaction::with('details')->where('invoice_number', $invoice)->firstOrFail();

        if ($transaction->order_status !== 'selesai') {
            return redirect()->route('tracking.index', ['invoice' => $transaction->invoice_number])
                ->with('error', 'Ulasan hanya dapat diberikan setelah pesanan selesai.');
        }

        $validated = $request->validate([
            'product_ratings' => 'nullable|array',
            'product_ratings.*' => 'nullable|integer|min:1|max:5',
            'product_comments' => 'nullable|array',
            'product_comments.*' => 'nullable|string|max:1000',
            'courier_rating' => 'nullable|integer|min:1|max:5',
            'courier_review' => 'nullable|string|max:1000',
        ]);

        $savedAny = false;
        $validProductIds = $transaction->details->pluck('product_id')->unique()->all();

        foreach (($validated['product_ratings'] ?? []) as $productId => $rating) {
            $pid = (int) $productId;
            if (!$rating || !in_array($pid, $validProductIds, true)) {
                continue;
            }

            $alreadyReviewed = \App\Models\Review::where('transaction_id', $transaction->id)
                ->where('product_id', $pid)
                ->exists();

            if (!$alreadyReviewed) {
                \App\Models\Review::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $pid,
                    'rating' => (int) $rating,
                    'comment' => trim((string) ($validated['product_comments'][$productId] ?? '')) ?: null,
                ]);

                $avg = \App\Models\Review::where('product_id', $pid)->avg('rating');
                \App\Models\Product::where('id', $pid)->update(['rating' => round((float) $avg, 1)]);
                $savedAny = true;
            }
        }

        if (!empty($validated['courier_rating']) && $transaction->courier_rating === null) {
            $transaction->update([
                'courier_rating' => (int) $validated['courier_rating'],
                'courier_review' => trim((string) ($validated['courier_review'] ?? '')) ?: null,
            ]);
            $savedAny = true;
        }

        $message = $savedAny
            ? 'Terima kasih! Pesanan selesai dan ulasan Anda berhasil disimpan.'
            : 'Terima kasih telah berbelanja di Al-Fazza Bakery!';

        return redirect('/')->with('success', $message);
    }

    public function storePushSubscription(Request $request, string $invoice, \App\Services\WebPushService $webPushService)
    {
        $transaction = Transaction::where('invoice_number', $invoice)->firstOrFail();

        if (!$webPushService->isConfigured()) {
            return response()->json(['success' => false, 'message' => 'Web Push belum dikonfigurasi.'], 503);
        }

        $validated = $request->validate([
            'endpoint' => 'required|url|max:2048',
            'keys.p256dh' => 'required|string|max:512',
            'keys.auth' => 'required|string|max:256',
            'contentEncoding' => 'nullable|string|max:32',
        ]);

        $webPushService->saveSubscriptionForOrder($transaction, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi perjalanan pesanan aktif.',
        ]);
    }

    public function show($invoice)
    {
        return redirect()->route('tracking.index', ['invoice' => $invoice]);
    }

    public function apiStatus($invoice)
    {
        $transaction = $this->findTransactionByCode(trim((string) $invoice));

        if (!$transaction) {
            return response()->json([
                'found' => false,
                'message' => 'Pesanan dengan nomor tersebut tidak ditemukan.',
            ], 404);
        }

        if ($transaction->payment_status === 'pending' && !empty($transaction->snap_token)) {
            $transaction = app(\App\Services\CheckoutService::class)->syncMidtransStatus($transaction);
        }

        return response()->json($this->formatTrackingPayload($transaction));
    }

    private function findTransactionByCode(string $code): ?Transaction
    {
        $upper = strtoupper(trim($code));
        if ($upper === '') {
            return null;
        }

        // 1. Cari berdasarkan nomor invoice lengkap (case-insensitive)
        $tx = Transaction::with([
            'details.product' => fn ($q) => $q->withTrashed(),
            'statusLogs',
            'courier',
        ])
            ->whereRaw('UPPER(invoice_number) = ?', [$upper])
            ->first();

        if ($tx) {
            return $tx;
        }

        // 2. Fallback: Cari berdasarkan kode pendek QR hari ini (contoh: MRK-01 atau KLP-04)
        $cleanCode = preg_replace('/^KODE\s*:\s*/i', '', $upper);
        if (preg_match('/^[A-Z0-9]{3}-\d{2,4}$/', $cleanCode)) {
            $qrTx = Transaction::with([
                'details.product' => fn ($q) => $q->withTrashed(),
                'statusLogs',
            ])
                ->where('order_type', 'qr')
                ->where('invoice_number', 'like', '%-' . $cleanCode)
                ->latest('id')
                ->first();

            if ($qrTx) {
                return $qrTx;
            }
        }

        return null;
    }

    private function formatTrackingPayload(Transaction $tx): array
    {
        $isQrOrder = $tx->order_type === 'qr';
        $shippingMethod = $tx->shipping_method ?? 'kurir_toko';
        $isExpeditionOrder = ($shippingMethod === 'ekspedisi');
        $isPickupOrder = ($shippingMethod === 'ambil_toko')
            || (in_array($tx->order_type, ['online', 'custom-order'], true) && stripos((string) $tx->delivery_address, 'Ambil di Toko') !== false);

        $isDeliveryOrder = in_array($tx->order_type, ['online', 'custom-order'], true)
            && !$isExpeditionOrder
            && !$isPickupOrder;

        $destLat = $tx->destination_lat ?? ($isDeliveryOrder ? self::DEFAULT_DEST_LAT : null);
        $destLng = $tx->destination_lng ?? ($isDeliveryOrder ? self::DEFAULT_DEST_LNG : null);

        $courierLat = $tx->courier_lat;
        $courierLng = $tx->courier_lng;

        if ($isDeliveryOrder && $tx->order_status === 'dikirim' && ($courierLat === null || $courierLng === null)) {
            $courierLat = CheckoutService::STORE_LAT;
            $courierLng = CheckoutService::STORE_LNG;
        }

        $distanceKm = null;
        $dynamicEtaMinutes = null;
        if ($courierLat !== null && $courierLng !== null && $destLat !== null && $destLng !== null) {
            $distanceKm = round($this->calculateHaversineKm((float) $courierLat, (float) $courierLng, (float) $destLat, (float) $destLng), 2);
            // Asumsi kecepatan rata-rata motor di kota ~22 km/jam + 3 menit serah terima
            $dynamicEtaMinutes = max(1, (int) ceil(($distanceKm / 22) * 60) + ($distanceKm > 0.1 ? 3 : 0));
        }

        $logs = $tx->statusLogs->map(function ($log) {
            return [
                'status' => $log->status,
                'title' => $log->title,
                'description' => $log->description,
                'time' => $log->created_at ? $log->created_at->format('H:i') : '-',
                'date' => $log->created_at ? $log->created_at->translatedFormat('d M Y') : '-',
            ];
        })->values()->all();

        if (empty($logs)) {
            $logs[] = [
                'status' => $tx->order_status,
                'title' => 'Pesanan Tercatat (' . strtoupper(str_replace('_', ' ', (string) $tx->order_status)) . ')',
                'description' => $isQrOrder
                    ? 'Pesanan QR ' . ($tx->table_number ?? '') . ' tercatat di sistem kasir Al-Fazza Bakery.'
                    : 'Pesanan tercatat di sistem Al-Fazza Bakery.',
                'time' => $tx->created_at ? $tx->created_at->format('H:i') : '-',
                'date' => $tx->created_at ? $tx->created_at->translatedFormat('d M Y') : '-',
            ];
        }

        $items = $tx->details->map(function ($detail) {
            return [
                'nama' => $detail->product->nama ?? 'Produk Dihapus',
                'qty' => $detail->qty,
                'subtotal' => $detail->subtotal,
            ];
        })->values()->all();

        return [
            'found' => true,
            'invoice_number' => $tx->invoice_number,
            'short_code' => $isQrOrder ? $tx->short_code : null,
            'table_number' => $tx->table_number,
            'order_type' => $tx->order_type,
            'payment_status' => $tx->payment_status,
            'payment_method' => $tx->payment_method,
            'order_status' => $tx->order_status,
            'shipping_method' => $shippingMethod,
            'shipping_cost' => (int) ($tx->shipping_cost ?? 0),
            'shipping_distance_km' => $tx->shipping_distance_km,
            'expedition_service' => $tx->expedition_service,
            'tracking_number' => $tx->tracking_number,
            'is_sameday' => (bool) $tx->is_sameday,
            'is_qr_order' => $isQrOrder,
            'is_delivery_order' => $isDeliveryOrder,
            'is_expedition_order' => $isExpeditionOrder,
            'is_pickup_order' => $isPickupOrder,
            'delivery_date' => $tx->delivery_date ? Carbon::parse($tx->delivery_date)->translatedFormat('d F Y') : null,
            'delivery_address' => $tx->delivery_address,
            'estimated_arrival' => $tx->estimated_arrival,
            'customer_name' => trim((string) $tx->customer_name) !== '' ? $tx->customer_name : 'Pelanggan',
            'total_amount' => $tx->total_amount,
            'custom_details' => $tx->custom_details,
            'created_at' => $tx->created_at ? $tx->created_at->translatedFormat('d M Y, H:i') : '-',
            'store' => [
                'lat' => CheckoutService::STORE_LAT,
                'lng' => CheckoutService::STORE_LNG,
                'name' => 'Al-Fazza Bakery',
                'address' => 'Jl. Edelweis III No.16 blok J2',
            ],
            'courier' => [
                'name' => $tx->courier->name ?? $tx->courier_name ?? 'Kurir Al-Fazza',
                'phone' => $tx->courier->phone ?? $tx->courier_phone ?? '081221315946',
                'vehicle_type' => $tx->courier_vehicle ?? $tx->courier?->vehicle_type ?? 'motor',
                'lat' => $courierLat !== null ? (float) $courierLat : null,
                'lng' => $courierLng !== null ? (float) $courierLng : null,
                'updated_at' => $tx->courier_updated_at ? $tx->courier_updated_at->format('H:i:s') : null,
            ],
            'destination' => [
                'lat' => $destLat !== null ? (float) $destLat : null,
                'lng' => $destLng !== null ? (float) $destLng : null,
                'has_exact_pin' => $tx->destination_lat !== null && $tx->destination_lng !== null,
            ],
            'distance_km' => $distanceKm,
            'dynamic_eta_minutes' => $dynamicEtaMinutes,
            'logs' => $logs,
            'items' => $items,
        ];
    }

    private function maskName(?string $name): string
    {
        if (!$name) return 'Pelanggan';
        $parts = explode(' ', trim($name));
        return collect($parts)->map(function ($word) {
            $len = mb_strlen($word);
            if ($len <= 2) return $word;
            return mb_substr($word, 0, 2) . str_repeat('*', max(1, $len - 3)) . mb_substr($word, -1);
        })->implode(' ');
    }

    private function calculateHaversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}
