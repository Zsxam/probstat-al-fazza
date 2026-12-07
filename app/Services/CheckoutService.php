<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\InventoryLog;
use App\Models\OrderStatusLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Midtrans\Config;
use Midtrans\Snap;
use Illuminate\Support\Facades\Mail;
use Exception;

class CheckoutService
{
    // Koordinat Toko Al-Fazza Bakery (Jl. Edelweis III No.16 blok J2)
    public const STORE_LAT = -6.9484908;
    public const STORE_LNG = 107.7289165;

    // Aturan Pengiriman Hybrid (Dalam Kota Maks 15 km & Ekspedisi Luar Kota Khusus Cookies)
    public const MAX_LOCAL_RADIUS_KM = 15.0;

    public const EXPEDITION_RATES = [
        'JNE Reguler' => 18000,
        'J&T Express' => 20000,
        'Paxel Next-Day' => 28000,
    ];

    public function calculateHaversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);
        return $earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    /**
     * Hitung ongkir kurir internal Al-Fazza berdasarkan jarak jalan (km):
     * <= 2 km: Gratis Ongkir (Rp 0)
     * > 2 km s/d 15 km: Rp 5.000 (base) + Rp 2.500 per km tambahan
     */
    public function calculateLocalShippingCost(float $distanceKm): int
    {
        if ($distanceKm <= 2.0) {
            return 0;
        }
        $extraKm = (int) ceil($distanceKm - 2.0);
        return 5000 + ($extraKm * 2500);
    }

    /**
     * Validasi kelayakan pengiriman & hitung ongkir secara aman di sisi server.
     */
    public function evaluateShippingQuote(
        array $items,
        string $shippingMethod = 'kurir_toko',
        ?float $destLat = null,
        ?float $destLng = null,
        ?string $expeditionService = null,
        ?float $clientRoadKm = null
    ): array {
        $productIds = collect($items)->pluck('id')->filter()->unique()->values()->all();
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $subtotal = 0;
        $nonCookieNames = [];
        foreach ($items as $item) {
            $pid = $item['id'] ?? null;
            $prod = $pid ? ($products[$pid] ?? null) : null;
            if (!$prod) {
                continue;
            }
            $qty = (int) ($item['quantity'] ?? $item['qty'] ?? 1);
            $subtotal += $prod->harga * $qty;
            if (strtolower((string) $prod->kategori) !== 'cookies') {
                $nonCookieNames[] = $prod->nama;
            }
        }

        $allCookies = count($nonCookieNames) === 0 && $products->count() > 0;
        $distanceKm = null;

        if ($destLat !== null && $destLng !== null) {
            $straightKm = $this->calculateHaversineKm(self::STORE_LAT, self::STORE_LNG, $destLat, $destLng);
            if ($clientRoadKm !== null && $clientRoadKm >= ($straightKm * 0.85) && $clientRoadKm <= max(3.0, $straightKm * 2.5)) {
                $distanceKm = round($clientRoadKm, 2);
            } else {
                $distanceKm = round($straightKm * 1.25, 2);
            }
        }

        if ($shippingMethod === 'ambil_toko') {
            return [
                'allowed' => true,
                'message' => 'Gratis Ongkir — Pesanan dapat diambil langsung di Al-Fazza Bakery.',
                'all_cookies' => $allCookies,
                'non_cookie_names' => array_values(array_unique($nonCookieNames)),
                'shipping_method' => 'ambil_toko',
                'distance_km' => 0.0,
                'shipping_cost' => 0,
                'expedition_service' => null,
                'subtotal' => $subtotal,
                'grand_total' => $subtotal,
                'max_radius_km' => self::MAX_LOCAL_RADIUS_KM,
                'expedition_rates' => self::EXPEDITION_RATES,
            ];
        }

        if ($shippingMethod === 'ekspedisi') {
            if (!$allCookies) {
                return [
                    'allowed' => false,
                    'message' => 'Pengiriman Ekspedisi Luar Kota hanya tersedia untuk produk kategori Cookies (tahan lama). Keranjang Anda berisi produk segar (' . implode(', ', array_slice(array_unique($nonCookieNames), 0, 3)) . ') yang hanya melayani Kurir Al-Fazza (≤ 15 km) atau Ambil di Toko.',
                    'all_cookies' => false,
                    'non_cookie_names' => array_values(array_unique($nonCookieNames)),
                    'shipping_method' => 'ekspedisi',
                    'distance_km' => $distanceKm,
                    'shipping_cost' => 0,
                    'expedition_service' => null,
                    'subtotal' => $subtotal,
                    'grand_total' => $subtotal,
                    'max_radius_km' => self::MAX_LOCAL_RADIUS_KM,
                    'expedition_rates' => self::EXPEDITION_RATES,
                ];
            }

            $service = array_key_exists((string) $expeditionService, self::EXPEDITION_RATES)
                ? (string) $expeditionService
                : 'JNE Reguler';
            $cost = self::EXPEDITION_RATES[$service];

            return [
                'allowed' => true,
                'message' => "Pengiriman luar kota tersedia via {$service} (khusus Cookies tahan lama).",
                'all_cookies' => true,
                'non_cookie_names' => [],
                'shipping_method' => 'ekspedisi',
                'distance_km' => $distanceKm,
                'shipping_cost' => $cost,
                'expedition_service' => $service,
                'subtotal' => $subtotal,
                'grand_total' => $subtotal + $cost,
                'max_radius_km' => self::MAX_LOCAL_RADIUS_KM,
                'expedition_rates' => self::EXPEDITION_RATES,
            ];
        }

        // Default: kurir_toko
        if ($distanceKm !== null && $distanceKm > self::MAX_LOCAL_RADIUS_KM) {
            $reason = $allCookies
                ? "Jarak Anda ({$distanceKm} km) melebihi radius Kurir Al-Fazza (maks. " . self::MAX_LOCAL_RADIUS_KM . " km). Karena pesanan Anda hanya berisi Cookies, silakan pilih Ekspedisi Luar Kota atau Ambil di Toko."
                : "Jarak Anda ({$distanceKm} km) melebihi radius Kurir Al-Fazza (maks. " . self::MAX_LOCAL_RADIUS_KM . " km). Demi menjaga kesegaran roti/kue basah, pengiriman luar kota tidak tersedia — silakan pilih Ambil di Toko (Gratis Ongkir).";

            return [
                'allowed' => false,
                'message' => $reason,
                'all_cookies' => $allCookies,
                'non_cookie_names' => array_values(array_unique($nonCookieNames)),
                'shipping_method' => 'kurir_toko',
                'distance_km' => $distanceKm,
                'shipping_cost' => 0,
                'expedition_service' => null,
                'subtotal' => $subtotal,
                'grand_total' => $subtotal,
                'max_radius_km' => self::MAX_LOCAL_RADIUS_KM,
                'expedition_rates' => self::EXPEDITION_RATES,
            ];
        }

        $cost = $distanceKm !== null ? $this->calculateLocalShippingCost($distanceKm) : 0;

        return [
            'allowed' => true,
            'message' => $distanceKm === null
                ? 'Tandai titik di peta agar ongkir & jarak kurir terhitung otomatis.'
                : ($cost === 0 ? "Gratis Ongkir (jarak {$distanceKm} km ≤ 2 km)!" : "Ongkir Kurir Al-Fazza untuk jarak {$distanceKm} km."),
            'all_cookies' => $allCookies,
            'non_cookie_names' => array_values(array_unique($nonCookieNames)),
            'shipping_method' => 'kurir_toko',
            'distance_km' => $distanceKm,
            'shipping_cost' => $cost,
            'expedition_service' => null,
            'subtotal' => $subtotal,
            'grand_total' => $subtotal + $cost,
            'max_radius_km' => self::MAX_LOCAL_RADIUS_KM,
            'expedition_rates' => self::EXPEDITION_RATES,
        ];
    }

    public function processCheckout($items, $customerData, $orderType, $paymentMethod, $amountPaid = 0, $changeAmount = 0, $paymentStatus = 'pending')
    {
        DB::beginTransaction();
        try {
            $invoice = ($orderType === 'kasir') ? 'POS-' . date('Ymd-His') : 'ALF-' . date('YmdHis');
            
            $serverGrandTotal = 0;
            $validItems = [];

            if (empty($items)) {
                throw new Exception('Keranjang kosong!');
            }

            foreach ($items as $item) {
                if (!isset($item['id'])) {
                    throw new Exception('Format keranjang sudah usang. Mohon kosongkan keranjang Anda dan tambahkan ulang produk.');
                }

                // Pessimistic Locking untuk mencegah race condition (2 orang beli barang sisa 1 di saat bersamaan)
                $product = Product::where('id', $item['id'])->lockForUpdate()->first();
                
                if (!$product) {
                    throw new Exception('Produk tidak ditemukan!');
                }

                $qty = isset($item['quantity']) ? $item['quantity'] : (isset($item['qty']) ? $item['qty'] : 1);

                if ($product->stok < $qty) {
                    throw new Exception('Stok ' . $product->nama . ' tidak mencukupi! Sisa stok: ' . $product->stok);
                }

                if ($product->is_available === false) {
                    throw new Exception('Produk ' . $product->nama . ' sedang tidak tersedia.');
                }

                $subtotal = $product->harga * $qty;
                $serverGrandTotal += $subtotal;

                $validItems[] = [
                    'product_id' => $product->id,
                    'qty' => $qty,
                    'price' => $product->harga,
                    'subtotal' => $subtotal,
                    'nama_produk' => $product->nama
                ];
            }

            $token = \Illuminate\Support\Str::random(32);

            // Evaluasi ongkir & validasi aturan pengiriman hybrid untuk pesanan online
            $shippingMethod = $customerData['shipping_method'] ?? ($orderType === 'kasir' ? 'ambil_toko' : 'kurir_toko');
            $shippingCost = 0;
            $shippingDistanceKm = null;
            $expeditionService = null;

            if ($orderType === 'online') {
                $quote = $this->evaluateShippingQuote(
                    $items,
                    $shippingMethod,
                    isset($customerData['destination_lat']) ? (float) $customerData['destination_lat'] : null,
                    isset($customerData['destination_lng']) ? (float) $customerData['destination_lng'] : null,
                    $customerData['expedition_service'] ?? null,
                    isset($customerData['shipping_distance_km']) ? (float) $customerData['shipping_distance_km'] : null
                );

                if (!$quote['allowed']) {
                    throw new Exception($quote['message']);
                }

                $shippingCost = (int) $quote['shipping_cost'];
                $shippingDistanceKm = $quote['distance_km'];
                $expeditionService = $quote['expedition_service'];
                $serverGrandTotal += $shippingCost;
            }

            // Deteksi otomatis pengiriman Same-Day jika Kurir Toko & tanggal kirim == hari ini
            $deliveryDate = $customerData['delivery_date'] ?? null;
            $isSameDay = ($orderType === 'online' && $shippingMethod === 'kurir_toko' && !empty($deliveryDate) && $deliveryDate === Carbon::today()->format('Y-m-d'));

            $estimatedArrival = null;
            if ($shippingMethod === 'ambil_toko') {
                $estimatedArrival = 'Siap diambil di Toko Al-Fazza Bakery';
            } elseif ($shippingMethod === 'ekspedisi') {
                $estimatedArrival = 'Ekspedisi ' . ($expeditionService ?? 'Reguler') . ' (Estimasi 1-3 hari)';
            } elseif ($isSameDay) {
                $estimatedArrival = 'Same-Day (Estimasi 30-60 menit setelah diproses)';
            }

            $transactionData = array_merge($customerData, [
                'invoice_number' => $invoice,
                'total_amount' => $serverGrandTotal,
                'payment_status' => $paymentStatus,
                'order_type' => $orderType,
                'order_status' => ($orderType === 'kasir') ? 'selesai' : 'baru',
                'payment_method' => $paymentMethod,
                'amount_paid' => $amountPaid,
                'change_amount' => $changeAmount,
                'shipping_method' => $shippingMethod,
                'shipping_cost' => $shippingCost,
                'shipping_distance_km' => $shippingDistanceKm,
                'expedition_service' => $expeditionService,
                'is_sameday' => $isSameDay,
                'estimated_arrival' => $estimatedArrival,
                'token' => $token,
            ]);

            if ($shippingMethod === 'ambil_toko' && $orderType === 'online') {
                $transactionData['delivery_address'] = 'Ambil di Toko (Al-Fazza Bakery)';
                $transactionData['destination_lat'] = null;
                $transactionData['destination_lng'] = null;
            }

            $transaction = Transaction::create($transactionData);

            foreach ($validItems as $vItem) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $vItem['product_id'],
                    'qty' => $vItem['qty'],
                    'price' => $vItem['price'],
                    'subtotal' => $vItem['subtotal'],
                ]);

                // Untuk order kasir: langsung kurangi stok karena pembayaran tunai/langsung
                // Untuk order online: stok BELUM dikurangi di sini. (Stok akan dikurangi oleh handleMidtransCallback saat status menjadi 'success')
                if ($orderType === 'kasir') {
                    $product = Product::find($vItem['product_id']);
                    $product->decrement('stok', $vItem['qty']);

                    InventoryLog::create([
                        'product_id' => $product->id,
                        'tipe' => 'keluar',
                        'jumlah' => $vItem['qty'],
                        'keterangan' => 'Terjual via Kasir (' . $invoice . ')',
                    ]);
                }
            }

            // Catat log status awal untuk fitur Live Tracking
            if ($orderType === 'kasir') {
                $this->recordStatusLog($transaction, 'selesai', 'Transaksi Kasir Selesai', 'Pembelian langsung di toko telah diselesaikan.');
            } else {
                $sameDayNote = $isSameDay ? ' (Pengiriman Same-Day)' : '';
                $this->recordStatusLog($transaction, 'baru', 'Pesanan Dibuat' . $sameDayNote, 'Pesanan berhasil dibuat dan menunggu konfirmasi pembayaran.');
            }

            $snapToken = null;
            if ($orderType !== 'kasir' || $paymentMethod !== 'Cash') {
                $this->configureMidtrans();

                $params = [
                    'transaction_details' => [
                        'order_id' => $invoice,
                        'gross_amount' => (int) $serverGrandTotal,
                    ],
                    'customer_details' => [
                        'first_name' => $customerData['customer_name'] ?? 'Guest',
                        'phone' => $customerData['customer_phone'] ?? '',
                    ],
                ];

                $snapToken = Snap::getSnapToken($params);
                $transaction->update(['snap_token' => $snapToken]);

                // Kirim email pending
                if (!empty($customerData['customer_email'])) {
                    try {
                        $linkInvoice = config('app.url') . '/checkout/invoice/' . $transaction->invoice_number . '?token=' . $transaction->token;
                        Mail::send('emails.invoice', ['transaction' => $transaction, 'linkInvoice' => $linkInvoice], function ($message) use ($transaction) {
                            $message->to($transaction->customer_email, $transaction->customer_name)
                                    ->subject('Tagihan Pesanan ' . $transaction->invoice_number);
                        });
                    } catch (Exception $e) {
                        \Illuminate\Support\Facades\Log::error('Email pending failed: ' . $e->getMessage());
                    }
                }
            }

            DB::commit();

            return [
                'success' => true,
                'transaction' => $transaction,
                'snap_token' => $snapToken,
                'invoice' => $invoice,
                'token' => $token
            ];
            
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function processQrOrder(array $items, string $tableNumber, string $paymentMethod, ?string $customerName = null, ?string $notes = null): array
    {
        DB::beginTransaction();
        try {
            if (empty($items)) {
                throw new Exception('Keranjang pesanan kosong!');
            }

            $todayPrefix = 'QR-' . date('Ymd') . '-';
            $dailySeq = Transaction::where('invoice_number', 'like', $todayPrefix . '%')
                ->lockForUpdate()
                ->count() + 1;
            $lettersPool = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
            do {
                $alpha = $lettersPool[random_int(0, strlen($lettersPool) - 1)]
                    . $lettersPool[random_int(0, strlen($lettersPool) - 1)]
                    . $lettersPool[random_int(0, strlen($lettersPool) - 1)];
                $shortCode = $alpha . '-' . str_pad((string) $dailySeq, 2, '0', STR_PAD_LEFT);
                $existsToday = Transaction::where('invoice_number', 'like', $todayPrefix . '%-' . $shortCode)->exists();
                if ($existsToday) {
                    $dailySeq++;
                }
            } while ($existsToday);

            $invoice = 'QR-' . date('Ymd-His') . '-' . $shortCode;
            $serverGrandTotal = 0;
            $validItems = [];

            foreach ($items as $item) {
                if (!isset($item['id'])) {
                    throw new Exception('Format keranjang pesanan tidak valid.');
                }

                $product = Product::where('id', $item['id'])->lockForUpdate()->first();
                if (!$product) {
                    throw new Exception('Produk tidak ditemukan!');
                }

                $qty = (int) ($item['qty'] ?? $item['quantity'] ?? 1);
                if ($qty < 1) {
                    throw new Exception('Jumlah pesanan minimal 1 pcs.');
                }

                if ($product->stok < $qty) {
                    throw new Exception('Stok ' . $product->nama . ' tidak mencukupi! Sisa stok: ' . $product->stok);
                }

                if ($product->is_available === false) {
                    throw new Exception('Produk ' . $product->nama . ' sedang tidak tersedia.');
                }

                $subtotal = $product->harga * $qty;
                $serverGrandTotal += $subtotal;

                $validItems[] = [
                    'product_id' => $product->id,
                    'qty' => $qty,
                    'price' => $product->harga,
                    'subtotal' => $subtotal,
                ];
            }

            $token = \Illuminate\Support\Str::random(32);
            $finalCustomerName = trim((string) $customerName) !== '' ? trim((string) $customerName) : 'Pelanggan ' . $tableNumber;
            $finalNotes = trim((string) $notes) !== '' ? trim((string) $notes) : '-';

            $transaction = Transaction::create([
                'invoice_number' => $invoice,
                'user_id' => null,
                'customer_name' => $finalCustomerName,
                'table_number' => $tableNumber,
                'delivery_address' => 'Makan di Tempat (' . $tableNumber . ')',
                'notes' => $finalNotes,
                'order_type' => 'qr',
                'total_amount' => $serverGrandTotal,
                'payment_status' => 'pending',
                'order_status' => 'baru',
                'payment_method' => $paymentMethod,
                'amount_paid' => 0,
                'change_amount' => 0,
                'token' => $token,
            ]);

            foreach ($validItems as $vItem) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $vItem['product_id'],
                    'qty' => $vItem['qty'],
                    'price' => $vItem['price'],
                    'subtotal' => $vItem['subtotal'],
                ]);

                $product = Product::find($vItem['product_id']);
                $product->decrement('stok', $vItem['qty']);

                InventoryLog::create([
                    'product_id' => $product->id,
                    'tipe' => 'keluar',
                    'jumlah' => $vItem['qty'],
                    'keterangan' => 'Pesanan QR ' . $tableNumber . ' (' . $invoice . ')',
                ]);
            }

            $snapToken = null;
            if ($paymentMethod !== 'Bayar di Kasir') {
                $this->configureMidtrans();

                $params = [
                    'transaction_details' => [
                        'order_id' => $invoice,
                        'gross_amount' => (int) $serverGrandTotal,
                    ],
                    'customer_details' => [
                        'first_name' => $finalCustomerName,
                    ],
                ];

                $snapToken = Snap::getSnapToken($params);
                $transaction->update(['snap_token' => $snapToken]);
            }

            DB::commit();

            return [
                'success' => true,
                'transaction' => $transaction,
                'snap_token' => $snapToken,
                'invoice' => $invoice,
                'token' => $token,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Sinkronisasi status pembayaran digital langsung ke Midtrans Status API
     * (fallback otomatis jika webhook Notification URL di Midtrans Sandbox sedang gangguan).
     */
    public function syncMidtransPaymentStatus(Transaction $transaction): Transaction
    {
        if (
            app()->runningUnitTests() ||
            $transaction->payment_method === 'Bayar di Kasir' ||
            $transaction->payment_status !== 'pending' ||
            $transaction->order_status === 'ditolak' ||
            empty($transaction->snap_token)
        ) {
            return $transaction;
        }

        $cacheKey = 'midtrans_sync_' . $transaction->id;
        if (!\Illuminate\Support\Facades\Cache::add($cacheKey, true, now()->addSeconds(2))) {
            return $transaction;
        }

        try {
            $this->configureMidtrans();
            $status = \Midtrans\Transaction::status($transaction->invoice_number);
            $txStatus = is_object($status) ? ($status->transaction_status ?? null) : ($status['transaction_status'] ?? null);
            $fraudStatus = is_object($status) ? ($status->fraud_status ?? null) : ($status['fraud_status'] ?? null);

            if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus !== 'challenge')) {
                DB::transaction(function () use ($transaction) {
                    $locked = Transaction::lockForUpdate()->find($transaction->id);
                    if ($locked && $locked->payment_status === 'pending' && $locked->order_status !== 'ditolak') {
                        $locked->update([
                            'payment_status' => 'success',
                            'amount_paid' => $locked->total_amount,
                        ]);
                    }
                });

                return $transaction->fresh();
            }

            if (in_array($txStatus, ['cancel', 'deny', 'expire'], true)) {
                $this->rejectQrOrder($transaction);
                return $transaction->fresh();
            }
        } catch (\Throwable $e) {
            // Abaikan sementara jika transaksi belum dibuat/dipilih di Midtrans atau koneksi terputus
        }

        return $transaction;
    }

    /**
     * Terima pembayaran pesanan QR secara atomik & idempoten (anti klik ganda).
     * Untuk metode "Bayar di Kasir": sekali klik langsung mengubah payment_status = success dan order_status = diproses.
     */
    public function acceptCashierPayment(Transaction $transaction, ?int $kasirId = null): array
    {
        $becameDiproses = false;

        $result = DB::transaction(function () use ($transaction, $kasirId, &$becameDiproses) {
            $locked = Transaction::lockForUpdate()->findOrFail($transaction->id);

            if ($locked->order_status === 'ditolak' || $locked->payment_status === 'failed') {
                return ['status' => 'rejected', 'transaction' => $locked];
            }

            if ($locked->payment_status === 'success') {
                return ['status' => 'already_paid', 'transaction' => $locked];
            }

            $updates = [
                'payment_status' => 'success',
                'amount_paid' => $locked->total_amount,
                'user_id' => $kasirId,
            ];

            if ($locked->payment_method === 'Bayar di Kasir' && in_array($locked->order_status, ['baru', 'dikonfirmasi'], true)) {
                $updates['order_status'] = 'diproses';
                $becameDiproses = true;
            }

            $locked->update($updates);

            return ['status' => 'processed', 'transaction' => $locked->fresh()];
        });

        if ($becameDiproses && $result['status'] === 'processed') {
            app(WebPushService::class)->notifyOrderStatusChanged($result['transaction'], 'diproses');
        }

        return $result;
    }

    public function rejectQrOrder(Transaction $transaction): bool
    {
        $cancelled = DB::transaction(function () use ($transaction) {
            $locked = Transaction::with('details')->lockForUpdate()->findOrFail($transaction->id);

            if ($locked->order_status === 'ditolak' || $locked->payment_status === 'failed' || $locked->payment_status === 'success' || $locked->order_status === 'selesai') {
                return false;
            }

            $invoiceTag = '(' . $locked->invoice_number . ')';
            $wasDeducted = InventoryLog::where('tipe', 'keluar')
                ->where('keterangan', 'like', '%' . $invoiceTag . '%')
                ->exists();
            $alreadyRestored = InventoryLog::where('tipe', 'masuk')
                ->where('keterangan', 'like', '%' . $invoiceTag . '%')
                ->exists();

            if ($wasDeducted && !$alreadyRestored) {
                foreach ($locked->details as $detail) {
                    $product = Product::where('id', $detail->product_id)->lockForUpdate()->first();
                    if ($product) {
                        $product->increment('stok', $detail->qty);

                        InventoryLog::create([
                            'product_id' => $product->id,
                            'tipe' => 'masuk',
                            'jumlah' => $detail->qty,
                            'keterangan' => 'Pengembalian Stok - Pesanan QR Ditolak (' . $locked->invoice_number . ')',
                        ]);
                    }
                }
            }

            $updateData = ['order_status' => 'ditolak'];
            if ($locked->payment_status === 'pending') {
                $updateData['payment_status'] = 'failed';
            }

            $locked->update($updateData);

            return true;
        });

        if ($cancelled) {
            $fresh = Transaction::find($transaction->id);
            if ($fresh) {
                app(WebPushService::class)->notifyOrderStatusChanged($fresh, 'ditolak');
            }
        }

        return $cancelled;
    }

    public function processCustomOrder($data, $invoice, $totalAmount)
    {
        DB::beginTransaction();
        try {
            $token = \Illuminate\Support\Str::random(32);
            $isSameDay = (!empty($data['delivery_date']) && $data['delivery_date'] === Carbon::today()->format('Y-m-d'));

            $transaction = Transaction::create([
                'invoice_number' => $invoice,
                'user_id' => $data['user_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],
                'delivery_date' => $data['delivery_date'],
                'is_sameday' => $isSameDay,
                'estimated_arrival' => $isSameDay ? 'Same-Day (Sesuai jadwal selesai dekorasi)' : null,
                'delivery_address' => $data['delivery_address'],
                'custom_details' => $data['custom_details'],
                'notes' => ($data['notes'] ?? '-'),
                'order_type' => 'custom-order',
                'total_amount' => $totalAmount, 
                'payment_status' => 'pending',
                'payment_method' => 'Midtrans (Pending)',
                'token' => $token,
            ]);

            $this->recordStatusLog($transaction, 'baru', 'Pesanan Custom Cake Dibuat', 'Pesanan kue kustom berhasil dicatat dan menunggu pembayaran.');

            $this->configureMidtrans();

            $params = [
                'transaction_details' => [
                    'order_id' => $invoice,
                    'gross_amount' => (int) $totalAmount,
                ],
                'customer_details' => [
                    'first_name' => $data['customer_name'],
                    'email' => $data['customer_email'],
                    'phone' => $data['customer_phone'],
                ],
            ];

            $snapToken = Snap::getSnapToken($params);
            $transaction->update(['snap_token' => $snapToken]);

            // Kirim email pending
            if (!empty($data['customer_email'])) {
                try {
                    $linkInvoice = config('app.url') . '/checkout/invoice/' . $transaction->invoice_number . '?token=' . $transaction->token;
                    Mail::send('emails.invoice', ['transaction' => $transaction, 'linkInvoice' => $linkInvoice], function ($message) use ($transaction) {
                        $message->to($transaction->customer_email, $transaction->customer_name)
                                ->subject('Tagihan Pesanan ' . $transaction->invoice_number);
                    });
                } catch (Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Email pending failed: ' . $e->getMessage());
                }
            }

            DB::commit();

            return [
                'success' => true,
                'snap_token' => $snapToken,
                'invoice' => $invoice,
                'token' => $token
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Sinkronisasi aktif status pembayaran langsung ke Midtrans API (Outbound).
     * Memastikan status transaksi tetap otomatis berubah menjadi LUNAS/GAGAL
     * meski berjalan di localhost (tanpa ngrok/webhook) atau saat webhook terlambat.
     */
    public function syncMidtransStatus(Transaction $transaction): Transaction
    {
        if (
            app()->environment('testing')
            || $transaction->payment_status !== 'pending'
            || empty($transaction->snap_token)
            || empty($transaction->invoice_number)
            || $transaction->order_type === 'qr'
        ) {
            return $transaction;
        }

        try {
            $this->configureMidtrans();
            $status = \Midtrans\Transaction::status($transaction->invoice_number);

            if (is_object($status) && !empty($status->transaction_status)) {
                $this->applyMidtransStatus(
                    $transaction->invoice_number,
                    (string) $status->transaction_status,
                    isset($status->payment_type) ? (string) $status->payment_type : null,
                    $status->gross_amount ?? $transaction->total_amount,
                    isset($status->fraud_status) ? (string) $status->fraud_status : null
                );

                $transaction->refresh();
            }
        } catch (Exception $e) {
            // 404 wajar jika user menutup popup Midtrans sebelum memilih metode pembayaran
            if (!str_contains($e->getMessage(), '404')) {
                \Illuminate\Support\Facades\Log::warning('Midtrans status sync skipped: ' . $e->getMessage());
            }
        }

        return $transaction;
    }

    /**
     * Terapkan perubahan status Midtrans secara idempoten (aman dipanggil berkali-kali
     * baik oleh Webhook maupun oleh syncMidtransStatus tanpa dobel potong stok / dobel email).
     */
    public function applyMidtransStatus(
        string $orderId,
        string $transactionStatus,
        ?string $paymentType = null,
        $grossAmount = null,
        ?string $fraudStatus = null
    ): bool {
        DB::beginTransaction();
        try {
            $transaksi = Transaction::where('invoice_number', $orderId)->lockForUpdate()->first();

            if (!$transaksi) {
                throw new Exception('Transaksi tidak ditemukan.');
            }

            $wasAlreadySuccess = ($transaksi->payment_status === 'success');
            $wasAlreadyFailed = ($transaksi->payment_status === 'failed');
            $shouldSendEmail = false;
            $resolvedType = $paymentType ?: ($transaksi->payment_method ?: 'midtrans');
            $resolvedAmount = $grossAmount !== null ? (int) $grossAmount : (int) $transaksi->total_amount;

            if ($transactionStatus === 'capture') {
                if ($resolvedType === 'credit_card' && $fraudStatus === 'challenge') {
                    if (!$wasAlreadySuccess) {
                        $transaksi->update(['payment_status' => 'pending', 'payment_method' => $resolvedType]);
                    }
                } else {
                    $transaksi->update([
                        'payment_status' => 'success',
                        'payment_method' => $resolvedType,
                        'amount_paid' => $resolvedAmount,
                    ]);
                    if (!$wasAlreadySuccess) {
                        if ($transaksi->order_type === 'online') {
                            $this->kurangiStokOnline($transaksi, $orderId);
                        }
                        $this->recordStatusLog(
                            $transaksi,
                            $transaksi->order_status,
                            'Pembayaran Lunas (' . strtoupper(str_replace('_', ' ', $resolvedType)) . ')',
                            'Pembayaran melalui Midtrans telah berhasil dikonfirmasi.'
                        );
                        $shouldSendEmail = true;
                    }
                }
            } elseif ($transactionStatus === 'settlement') {
                $transaksi->update([
                    'payment_status' => 'success',
                    'payment_method' => $resolvedType,
                    'amount_paid' => $resolvedAmount,
                ]);
                if (!$wasAlreadySuccess) {
                    if ($transaksi->order_type === 'online') {
                        $this->kurangiStokOnline($transaksi, $orderId);
                    }
                    $this->recordStatusLog(
                        $transaksi,
                        $transaksi->order_status,
                        'Pembayaran Lunas (' . strtoupper(str_replace('_', ' ', $resolvedType)) . ')',
                        'Pembayaran melalui Midtrans telah berhasil dikonfirmasi.'
                    );
                    $shouldSendEmail = true;
                }
            } elseif ($transactionStatus === 'pending') {
                if (!$wasAlreadySuccess) {
                    $updatePending = ['payment_status' => 'pending'];
                    if (!empty($paymentType)) {
                        $updatePending['payment_method'] = $paymentType;
                    }
                    $transaksi->update($updatePending);
                }
            } elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'], true)) {
                if (!$wasAlreadySuccess) {
                    $transaksi->update(['payment_status' => 'failed']);
                    if (!$wasAlreadyFailed) {
                        $this->recordStatusLog(
                            $transaksi,
                            'gagal',
                            'Pembayaran Dibatalkan / Kedaluwarsa',
                            'Transaksi dibatalkan atau melewati batas waktu pembayaran.'
                        );
                        $shouldSendEmail = true;
                    }
                }
            }

            if ($shouldSendEmail && $transaksi->customer_email && in_array($transaksi->payment_status, ['success', 'failed'], true)) {
                try {
                    $linkInvoice = config('app.url') . '/checkout/invoice/' . $transaksi->invoice_number . '?token=' . $transaksi->token;
                    $emailTemplate = ($transaksi->payment_status === 'success') ? 'emails.invoice-paid' : 'emails.invoice';

                    Mail::send($emailTemplate, ['transaction' => $transaksi, 'linkInvoice' => $linkInvoice], function ($message) use ($transaksi) {
                        $message->to($transaksi->customer_email, $transaksi->customer_name)
                                ->subject('Status Pembayaran Pesanan ' . $transaksi->invoice_number);
                    });
                } catch (Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Email failed: ' . $e->getMessage());
                }
            }

            DB::commit();
            return true;
        } catch (Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Error applyMidtransStatus: ' . $e->getMessage() . ' di baris ' . $e->getLine());
            return false;
        }
    }

    public function handleMidtransCallback($notification)
    {
        try {
            $this->configureMidtrans();
            $notif = new \Midtrans\Notification();

            return $this->applyMidtransStatus(
                (string) $notif->order_id,
                (string) $notif->transaction_status,
                isset($notif->payment_type) ? (string) $notif->payment_type : null,
                $notif->gross_amount ?? null,
                isset($notif->fraud_status) ? (string) $notif->fraud_status : null
            );
        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('Gaib Error di Callback: ' . $e->getMessage() . ' di baris ' . $e->getLine());
            return false;
        }
    }

    public function recordStatusLog(Transaction $transaction, string $status, string $title, ?string $description = null): OrderStatusLog
    {
        return OrderStatusLog::create([
            'transaction_id' => $transaction->id,
            'status' => $status,
            'title' => $title,
            'description' => $description,
        ]);
    }

    // Konfigurasi Midtrans SDK — dipanggil sebelum setiap operasi Midtrans.
    // SSL bypass hanya diaktifkan di environment local (localhost/XAMPP).
    
    private function configureMidtrans()
    {
        Config::$serverKey    = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production', false);
        Config::$isSanitized  = true;
        Config::$is3ds        = true;

        // Bypass verifikasi SSL hanya di environment local.
        // Di production, SSL harus tetap aktif untuk keamanan transaksi.
        if (app()->environment('local')) {
            Config::$curlOptions = [
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_SSL_VERIFYPEER => 0,
                // Wajib non-empty array agar Midtrans SDK tidak menghapus header Authorization!
                CURLOPT_HTTPHEADER     => ['X-App-Name: Al-Fazza-Bakery'],
            ];
        }
    }

    
    // Kurangi stok produk setelah pembayaran online dikonfirmasi sukses oleh Midtrans.
    // Dipanggil dari handleMidtransCallback saat status settlement atau capture+success.
    
    private function kurangiStokOnline($transaksi, $order_id)
    {
        $details = TransactionDetail::where('transaction_id', $transaksi->id)->get();
        foreach ($details as $detail) {
            $product = Product::find($detail->product_id);
            if ($product) {
                $product->decrement('stok', $detail->qty);

                InventoryLog::create([
                    'product_id' => $product->id,
                    'tipe'       => 'keluar',
                    'jumlah'     => $detail->qty,
                    'keterangan' => 'Terjual Online (' . $order_id . ')',
                ]);
            }
        }
    }
}
