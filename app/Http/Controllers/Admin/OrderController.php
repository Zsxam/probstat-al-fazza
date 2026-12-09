<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Services\CheckoutService;
use App\Http\Requests\UpdateOrderStatusRequest;

class OrderController extends Controller
{
    public function pesananIndex(Request $request)
    {
        $query = Transaction::with([
            'details.product' => function ($q) {
                $q->withTrashed();
            },
            'courier',
        ])
            ->where('payment_status', 'success');

        if ($request->filled('status')) {
            $query->where('order_status', $request->status);
        }

        if ($request->filled('jenis')) {
            $query->where('order_type', $request->jenis);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('table_number', 'like', "%{$search}%")
                  ->orWhere('tracking_number', 'like', "%{$search}%");
            });
        }

        $pesanan = $query
            ->orderByRaw("CASE WHEN order_status IN ('selesai', 'ditolak') THEN 1 ELSE 0 END ASC")
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();
        $activeCouriers = User::where('role', 'kurir')->where('is_active', true)->orderBy('name')->get();

        return view('admin.pesanan.index', compact('pesanan', 'activeCouriers'));
    }

    /**
     * Endpoint polling ringan (2 detik) untuk notifikasi pesanan masuk di panel Admin.
     */
    public function checkNew(CheckoutService $checkoutService)
    {
        // Sinkronisasi cepat maksimal 3 pesanan online/custom pending terbaru ke Midtrans (throttled 3 detik per transaksi)
        $pendingOnline = Transaction::whereIn('order_type', ['online', 'custom-order'])
            ->where('payment_status', 'pending')
            ->whereNotNull('snap_token')
            ->latest('id')
            ->take(3)
            ->get();

        foreach ($pendingOnline as $pendingTx) {
            $cacheKey = 'admin_midtrans_sync_' . $pendingTx->id;
            if (\Illuminate\Support\Facades\Cache::add($cacheKey, true, now()->addSeconds(3))) {
                $checkoutService->syncMidtransStatus($pendingTx);
            }
        }

        $newOrders = Transaction::with(['details.product' => function ($q) {
            $q->withTrashed();
        }])
            ->whereIn('order_type', ['online', 'custom-order'])
            ->where('payment_status', 'success')
            ->where('order_status', 'baru')
            ->orderBy('id', 'asc')
            ->get();

        $orders = $newOrders->map(function (Transaction $tx) {
            if ($tx->order_type === 'custom-order') {
                $itemsSummary = 'Custom Cake' . ($tx->custom_details ? ' — ' . \Illuminate\Support\Str::limit($tx->custom_details, 45) : '');
                $typeLabel = 'Custom Cake';
            } else {
                $itemsSummary = $tx->details
                    ->take(3)
                    ->map(fn ($d) => $d->qty . 'x ' . ($d->product->nama ?? 'Produk'))
                    ->implode(', ');
                if ($tx->details->count() > 3) {
                    $itemsSummary .= ' (+' . ($tx->details->count() - 3) . ' lainnya)';
                }
                $typeLabel = $tx->is_sameday ? 'Online • Same-Day' : 'Online';
            }

            return [
                'id' => $tx->id,
                'invoice_number' => $tx->invoice_number,
                'customer_name' => $tx->customer_name ?: 'Pelanggan',
                'type_label' => $typeLabel,
                'total_formatted' => 'Rp ' . number_format($tx->total_amount, 0, ',', '.'),
                'items_summary' => $itemsSummary,
                'created_time' => $tx->created_at ? $tx->created_at->translatedFormat('d M Y, H:i') : '-',
                'time_short' => $tx->created_at ? $tx->created_at->format('H:i') : '-',
                'url' => route('admin.pesanan.index', ['search' => $tx->invoice_number]),
            ];
        })->values();

        return response()->json([
            'pending_count' => $newOrders->count(),
            'orders' => $orders,
        ]);
    }

    /**
     * Tugaskan kurir internal ke pesanan tertentu (agar muncul di dashboard login Kurir)
     */
    public function assignCourier(Request $request, $id)
    {
        $validated = $request->validate([
            'courier_id' => 'required|integer|exists:users,id',
        ]);

        $courier = User::where('id', $validated['courier_id'])->where('role', 'kurir')->firstOrFail();
        $transaction = Transaction::findOrFail($id);

        if ($transaction->order_status !== 'diproses') {
            return redirect()->route('admin.pesanan.index')
                ->with('error', 'Ubah status pesanan menjadi "Diproses" terlebih dahulu sebelum menugaskan kurir.');
        }

        $vehicleType = $courier->vehicle_type ?? 'motor';
        $vehicleLabel = $vehicleType === 'mobil' ? 'Mobil' : 'Motor';

        $updateData = [
            'courier_id' => $courier->id,
            'courier_name' => $courier->name,
            'courier_phone' => $courier->phone ?? '081221315946',
            'courier_vehicle' => $vehicleType,
        ];

        if ($transaction->courier_lat === null || $transaction->courier_lng === null) {
            $updateData['courier_lat'] = CheckoutService::STORE_LAT;
            $updateData['courier_lng'] = CheckoutService::STORE_LNG;
            $updateData['courier_updated_at'] = now();
        }

        $transaction->update($updateData);

        OrderStatusLog::create([
            'transaction_id' => $transaction->id,
            'status' => $transaction->order_status,
            'title' => "Kurir Ditugaskan ({$courier->name})",
            'description' => "Pesanan telah ditugaskan kepada kurir internal {$courier->name} dan menunggu kurir berangkat dari toko.",
        ]);

        return redirect()->route('admin.pesanan.index')->with('success', "Kurir {$courier->name} berhasil ditugaskan untuk invoice {$transaction->invoice_number}! Status tetap Diproses hingga kurir mulai mengantar.");
    }

    /**
     * Input nomor resi pengiriman ekspedisi luar kota (Khusus Cookies).
     * Layanan ekspedisi dikunci sesuai pilihan pelanggan saat checkout.
     */
    public function updateResi(Request $request, $id)
    {
        $validated = $request->validate([
            'tracking_number' => 'required|string|max:100',
        ]);

        $transaction = Transaction::findOrFail($id);
        $expeditionService = $transaction->expedition_service ?: 'JNE Reguler';
        $resi = strtoupper(trim($validated['tracking_number']));

        $transaction->update([
            'shipping_method' => 'ekspedisi',
            'expedition_service' => $expeditionService,
            'tracking_number' => $resi,
            'order_status' => $transaction->order_status === 'selesai' ? 'selesai' : 'dikirim',
            'estimated_arrival' => 'Dikirim via ' . $expeditionService . ' (Resi: ' . $resi . ')',
        ]);

        OrderStatusLog::create([
            'transaction_id' => $transaction->id,
            'status' => 'dikirim',
            'title' => 'Paket Diserahkan ke Ekspedisi (' . $expeditionService . ')',
            'description' => 'Nomor Resi: ' . $resi . '. Paket sedang dikirim ke alamat luar kota Anda.',
        ]);

        app(\App\Services\WebPushService::class)->notifyTrackingUpdate(
            $transaction,
            'Paket Diserahkan ke Ekspedisi',
            'Resi ' . $resi . ' (' . $expeditionService . ').',
            'dikirim'
        );

        if ($transaction->customer_email) {
            try {
                \Illuminate\Support\Facades\Mail::to($transaction->customer_email)->send(new \App\Mail\OrderStatusUpdated($transaction));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Gagal kirim email resi: ' . $e->getMessage());
            }
        }

        return redirect()->route('admin.pesanan.index')->with('success', 'Nomor resi ekspedisi berhasil disimpan & status diubah ke Dikirim!');
    }

    public function pesananUpdateStatus(UpdateOrderStatusRequest $request, $id)
    {
        $transaction = Transaction::findOrFail($id);
        $newStatus = $request->order_status;

        $isCourierDelivery = in_array($transaction->order_type, ['online', 'custom-order'], true)
            && ($transaction->shipping_method ?? 'kurir_toko') === 'kurir_toko';

        if ($isCourierDelivery && $newStatus === 'selesai') {
            return redirect()->route('admin.pesanan.index')->with('error', 'Konfirmasi pesanan selesai hanya dapat dilakukan oleh kurir yang bertugas.');
        }

        if ($isCourierDelivery && $newStatus === 'dikirim' && empty($transaction->courier_id)) {
            return redirect()->route('admin.pesanan.index')->with('error', 'Tugaskan kurir terlebih dahulu (saat status Diproses) sebelum pesanan dikirim.');
        }

        $updateData = [
            'order_status' => $newStatus,
        ];

        // Jika status berubah menjadi 'dikirim' untuk pesanan kurir internal, inisialisasi lokasi kurir di titik toko
        if ($newStatus === 'dikirim' && $isCourierDelivery) {
            if ($transaction->courier_lat === null || $transaction->courier_lng === null) {
                $updateData['courier_lat'] = CheckoutService::STORE_LAT;
                $updateData['courier_lng'] = CheckoutService::STORE_LNG;
                $updateData['courier_updated_at'] = now();
            }
            if (empty($transaction->courier_name)) {
                $updateData['courier_name'] = 'Kurir Al-Fazza';
            }
            if (empty($transaction->courier_phone)) {
                $updateData['courier_phone'] = '081221315946';
            }
            if (empty($transaction->estimated_arrival)) {
                $updateData['estimated_arrival'] = $transaction->is_sameday ? 'Same-Day (Estimasi 15-30 menit)' : 'Estimasi 20-40 menit';
            }
        } elseif ($newStatus === 'dikirim' && ($transaction->shipping_method ?? '') === 'ambil_toko') {
            $updateData['estimated_arrival'] = 'Siap diambil langsung di Toko Al-Fazza Bakery';
        }

        $transaction->update($updateData);

        [$title, $description] = $this->statusLogText($transaction, $newStatus);
        OrderStatusLog::create([
            'transaction_id' => $transaction->id,
            'status' => $newStatus,
            'title' => $title,
            'description' => $description,
        ]);

        app(\App\Services\WebPushService::class)->notifyTrackingUpdate(
            $transaction,
            $title,
            $description,
            $newStatus
        );

        if ($transaction->customer_email) {
            try {
                \Illuminate\Support\Facades\Mail::to($transaction->customer_email)->send(new \App\Mail\OrderStatusUpdated($transaction));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Gagal kirim email: ' . $e->getMessage());
            }
        }

        return redirect()->route('admin.pesanan.index')->with('success', 'Status pesanan diperbarui & log tracking telah dicatat!');
    }

    /**
     * Halaman Panel Kurir / Live GPS Tracking untuk Admin & Demo Same-Day
     */
    public function courierPanel($id)
    {
        $transaction = Transaction::with(['details.product' => function ($q) {
            $q->withTrashed();
        }, 'statusLogs', 'courier'])->findOrFail($id);

        $storeCoords = [
            'lat' => CheckoutService::STORE_LAT,
            'lng' => CheckoutService::STORE_LNG,
        ];

        $defaultDest = [
            'lat' => $transaction->destination_lat ?? -6.9398000,
            'lng' => $transaction->destination_lng ?? 107.7252000,
        ];

        return view('admin.pesanan.courier', compact('transaction', 'storeCoords', 'defaultDest'));
    }

    /**
     * Update info pengiriman dari Panel Admin (tanpa mengizinkan perubahan koordinat kurir maupun pemesan)
     */
    public function updateCourierLocation(Request $request, $id)
    {
        $validated = $request->validate([
            'courier_name' => 'nullable|string|max:100',
            'courier_phone' => 'nullable|string|max:25',
            'estimated_arrival' => 'nullable|string|max:100',
            'order_status' => 'nullable|in:baru,diproses,dikirim,selesai',
            'log_note' => 'nullable|string|max:255',
        ]);

        $transaction = Transaction::findOrFail($id);
        $oldStatus = $transaction->order_status;

        $isCourierDelivery = in_array($transaction->order_type, ['online', 'custom-order'], true)
            && ($transaction->shipping_method ?? 'kurir_toko') === 'kurir_toko';

        if ($isCourierDelivery && ($validated['order_status'] ?? null) === 'selesai' && $oldStatus !== 'selesai') {
            return response()->json([
                'success' => false,
                'message' => 'Konfirmasi pesanan selesai hanya dapat dilakukan oleh kurir yang bertugas.',
            ], 422);
        }

        $updateData = [];

        if (!empty($validated['courier_name'])) {
            $updateData['courier_name'] = $validated['courier_name'];
        } elseif (empty($transaction->courier_name)) {
            $updateData['courier_name'] = 'Kurir Al-Fazza';
        }

        if (!empty($validated['courier_phone'])) {
            $updateData['courier_phone'] = $validated['courier_phone'];
        }

        if (array_key_exists('estimated_arrival', $validated) && $validated['estimated_arrival'] !== null) {
            $updateData['estimated_arrival'] = $validated['estimated_arrival'];
        }

        if (!empty($validated['order_status'])) {
            $updateData['order_status'] = $validated['order_status'];
            if ($validated['order_status'] === 'dikirim' && ($transaction->courier_lat === null || $transaction->courier_lng === null)) {
                $updateData['courier_lat'] = CheckoutService::STORE_LAT;
                $updateData['courier_lng'] = CheckoutService::STORE_LNG;
                $updateData['courier_updated_at'] = now();
            }
        }

        if (!empty($updateData)) {
            $transaction->update($updateData);
        }

        if (!empty($validated['order_status']) && $validated['order_status'] !== $oldStatus) {
            [$title, $description] = $this->statusLogText($transaction, $validated['order_status']);
            if (!empty($validated['log_note'])) {
                $description = $validated['log_note'];
            }
            OrderStatusLog::create([
                'transaction_id' => $transaction->id,
                'status' => $validated['order_status'],
                'title' => $title,
                'description' => $description,
            ]);
        } elseif (!empty($validated['log_note'])) {
            OrderStatusLog::create([
                'transaction_id' => $transaction->id,
                'status' => $transaction->order_status,
                'title' => 'Pembaruan Pengiriman Kurir',
                'description' => $validated['log_note'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data pengiriman berhasil diperbarui.',
            'courier_lat' => $transaction->courier_lat !== null ? (float) $transaction->courier_lat : null,
            'courier_lng' => $transaction->courier_lng !== null ? (float) $transaction->courier_lng : null,
            'order_status' => $transaction->order_status,
            'updated_at' => ($transaction->courier_updated_at ?? now())->format('H:i:s'),
        ]);
    }

    private function statusLogText(Transaction $transaction, string $status): array
    {
        if ($transaction->order_type === 'qr') {
            return match ($status) {
                'baru' => ['Pesanan QR Masuk', 'Pesanan ' . ($transaction->table_number ?? 'Meja') . ' telah diterima sistem.'],
                'dikonfirmasi' => ['Pesanan Dikonfirmasi Kasir', 'Pesanan Anda telah dikonfirmasi oleh kasir.'],
                'diproses' => ['Sedang Disiapkan di Dapur', 'Tim kami sedang menyiapkan pesanan Anda.'],
                'siap_disajikan' => ['Pesanan Siap Disajikan!', 'Pesanan Anda sudah siap disajikan ke ' . ($transaction->table_number ?? 'meja Anda') . '.'],
                'ditolak' => ['Pesanan Ditolak / Dibatalkan', 'Mohon maaf, pesanan dibatalkan oleh kasir.'],
                'selesai' => ['Pesanan Selesai', 'Pesanan telah diselesaikan. Selamat menikmati!'],
                default => ['Pembaruan Status', 'Status pesanan diperbarui.'],
            };
        }

        $shipMethod = $transaction->shipping_method ?? 'kurir_toko';

        if ($shipMethod === 'ambil_toko') {
            return match ($status) {
                'baru' => ['Pesanan Diterima', 'Pesanan ambil di toko telah masuk dan menunggu antrean dapur.'],
                'diproses' => ['Sedang Disiapkan di Dapur', 'Pesanan Anda sedang dibuat/dikemas segar oleh tim Al-Fazza Bakery.'],
                'dikirim' => ['Pesanan Siap Diambil di Toko', 'Pesanan Anda sudah selesai dibuat dan siap diambil langsung di Al-Fazza Bakery.'],
                'selesai' => ['Pesanan Telah Diambil', 'Pesanan telah diambil pelanggan di Al-Fazza Bakery. Terima kasih!'],
                default => ['Pembaruan Status', 'Status pesanan diperbarui.'],
            };
        }

        if ($shipMethod === 'ekspedisi') {
            return match ($status) {
                'baru' => ['Pesanan Diterima', 'Pesanan ekspedisi telah masuk dan menunggu antrean pengemasan.'],
                'diproses' => ['Sedang Dikemas untuk Ekspedisi', 'Pesanan Cookies Anda sedang dikemas aman untuk pengiriman luar kota.'],
                'dikirim' => [
                    'Dikirim via ' . ($transaction->expedition_service ?? 'Ekspedisi'),
                    'Paket telah diserahkan ke ' . ($transaction->expedition_service ?? 'pihak ekspedisi') . ($transaction->tracking_number ? ' (Resi: ' . $transaction->tracking_number . ').' : '.')
                ],
                'selesai' => ['Pesanan Telah Diterima', 'Paket ekspedisi telah tiba dan diterima pelanggan. Terima kasih!'],
                default => ['Pembaruan Status', 'Status pesanan diperbarui.'],
            };
        }

        return match ($status) {
            'baru' => ['Pesanan Diterima', 'Pesanan telah masuk dan menunggu antrean dapur.'],
            'diproses' => ['Sedang Dipanggang & Dikemas', 'Pesanan Anda sedang dibuat/dikemas segar oleh tim Al-Fazza Bakery.'],
            'dikirim' => [
                'Kurir Dalam Perjalanan',
                'Kurir (' . ($transaction->courier_name ?? 'Kurir Al-Fazza') . ') sedang mengantar pesanan menuju alamat Anda.'
            ],
            'selesai' => ['Pesanan Telah Diterima', 'Pesanan telah sampai dan diterima oleh pelanggan. Terima kasih!'],
            default => ['Pembaruan Status', 'Status pesanan diperbarui.'],
        };
    }
}
