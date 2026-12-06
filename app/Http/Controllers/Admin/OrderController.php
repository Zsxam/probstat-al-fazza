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

        $pesanan = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        $activeCouriers = User::where('role', 'kurir')->where('is_active', true)->orderBy('name')->get();

        return view('admin.pesanan.index', compact('pesanan', 'activeCouriers'));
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

        $updateData = [
            'courier_id' => $courier->id,
            'courier_name' => $courier->name,
            'courier_phone' => $courier->phone ?? '081221315946',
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
            'title' => 'Kurir Ditugaskan (' . $courier->name . ')',
            'description' => "Pesanan telah ditugaskan kepada kurir internal {$courier->name}.",
        ]);

        return redirect()->route('admin.pesanan.index')->with('success', "Kurir {$courier->name} berhasil ditugaskan untuk invoice {$transaction->invoice_number}!");
    }

    /**
     * Input nomor resi pengiriman ekspedisi luar kota (Khusus Cookies)
     */
    public function updateResi(Request $request, $id)
    {
        $validated = $request->validate([
            'expedition_service' => 'required|string|max:60',
            'tracking_number' => 'required|string|max:100',
        ]);

        $transaction = Transaction::findOrFail($id);

        $transaction->update([
            'shipping_method' => 'ekspedisi',
            'expedition_service' => $validated['expedition_service'],
            'tracking_number' => strtoupper(trim($validated['tracking_number'])),
            'order_status' => $transaction->order_status === 'selesai' ? 'selesai' : 'dikirim',
            'estimated_arrival' => 'Dikirim via ' . $validated['expedition_service'] . ' (Resi: ' . strtoupper(trim($validated['tracking_number'])) . ')',
        ]);

        OrderStatusLog::create([
            'transaction_id' => $transaction->id,
            'status' => 'dikirim',
            'title' => 'Paket Diserahkan ke Ekspedisi (' . $validated['expedition_service'] . ')',
            'description' => 'Nomor Resi: ' . strtoupper(trim($validated['tracking_number'])) . '. Paket sedang dikirim ke alamat luar kota Anda.',
        ]);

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

        $updateData = [
            'order_status' => $newStatus,
        ];

        // Jika status berubah menjadi 'dikirim' untuk pesanan delivery, inisialisasi lokasi kurir di titik toko
        if ($newStatus === 'dikirim' && in_array($transaction->order_type, ['online', 'custom-order'], true)) {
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
        }

        $transaction->update($updateData);

        [$title, $description] = $this->statusLogText($transaction, $newStatus);
        OrderStatusLog::create([
            'transaction_id' => $transaction->id,
            'status' => $newStatus,
            'title' => $title,
            'description' => $description,
        ]);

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
        }, 'statusLogs'])->findOrFail($id);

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
     * Update posisi GPS Kurir secara real-time (via GPS HP, klik peta, atau simulasi demo)
     */
    public function updateCourierLocation(Request $request, $id)
    {
        $validated = $request->validate([
            'courier_lat' => 'required|numeric|between:-90,90',
            'courier_lng' => 'required|numeric|between:-180,180',
            'destination_lat' => 'nullable|numeric|between:-90,90',
            'destination_lng' => 'nullable|numeric|between:-180,180',
            'courier_name' => 'nullable|string|max:100',
            'courier_phone' => 'nullable|string|max:25',
            'estimated_arrival' => 'nullable|string|max:100',
            'order_status' => 'nullable|in:baru,diproses,dikirim,selesai',
            'log_note' => 'nullable|string|max:255',
        ]);

        $transaction = Transaction::findOrFail($id);
        $oldStatus = $transaction->order_status;

        $updateData = [
            'courier_lat' => $validated['courier_lat'],
            'courier_lng' => $validated['courier_lng'],
            'courier_updated_at' => now(),
        ];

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

        if (isset($validated['destination_lat']) && isset($validated['destination_lng'])) {
            $updateData['destination_lat'] = $validated['destination_lat'];
            $updateData['destination_lng'] = $validated['destination_lng'];
        }

        if (!empty($validated['order_status'])) {
            $updateData['order_status'] = $validated['order_status'];
        }

        $transaction->update($updateData);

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
            'message' => 'Lokasi kurir berhasil diperbarui.',
            'courier_lat' => (float) $transaction->courier_lat,
            'courier_lng' => (float) $transaction->courier_lng,
            'order_status' => $transaction->order_status,
            'updated_at' => $transaction->courier_updated_at->format('H:i:s'),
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

        return match ($status) {
            'baru' => ['Pesanan Diterima', 'Pesanan telah masuk dan menunggu antrean dapur.'],
            'diproses' => ['Sedang Dipanggang & Dikemas', 'Pesanan Anda sedang dibuat/dikemas segar oleh tim Al-Fazza Bakery.'],
            'dikirim' => [
                $transaction->is_sameday ? 'Kurir Same-Day Dalam Perjalanan' : 'Kurir Dalam Perjalanan',
                'Kurir (' . ($transaction->courier_name ?? 'Kurir Al-Fazza') . ') sedang mengantar pesanan menuju alamat Anda.'
            ],
            'selesai' => ['Pesanan Telah Diterima', 'Pesanan telah sampai dan diterima oleh pelanggan. Terima kasih!'],
            default => ['Pembaruan Status', 'Status pesanan diperbarui.'],
        };
    }
}
