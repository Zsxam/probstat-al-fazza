<?php

namespace App\Http\Controllers\Kurir;

use App\Http\Controllers\Controller;
use App\Models\OrderStatusLog;
use App\Models\Transaction;
use App\Services\CheckoutService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $courierId = Auth::id();

        $activeDeliveries = Transaction::with(['details.product' => fn ($q) => $q->withTrashed()])
            ->where('courier_id', $courierId)
            ->where('payment_status', 'success')
            ->whereIn('order_status', ['baru', 'diproses', 'dikirim'])
            ->orderByDesc('is_sameday')
            ->orderBy('delivery_date', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        $completedDeliveries = Transaction::with(['details.product' => fn ($q) => $q->withTrashed()])
            ->where('courier_id', $courierId)
            ->where('payment_status', 'success')
            ->where('order_status', 'selesai')
            ->orderBy('updated_at', 'desc')
            ->paginate(5, ['*'], 'riwayat_page')
            ->withQueryString();

        $stats = [
            'siap_antar' => $activeDeliveries->whereIn('order_status', ['baru', 'diproses'])->count(),
            'sedang_antar' => $activeDeliveries->where('order_status', 'dikirim')->count(),
            'selesai_hari_ini' => Transaction::where('courier_id', $courierId)
                ->where('order_status', 'selesai')
                ->whereDate('updated_at', Carbon::today())
                ->count(),
        ];

        return view('kurir.dashboard', compact('activeDeliveries', 'completedDeliveries', 'stats'));
    }

    public function showDelivery($id)
    {
        $transaction = Transaction::with(['details.product' => fn ($q) => $q->withTrashed(), 'statusLogs'])
            ->where('id', $id)
            ->where('courier_id', Auth::id())
            ->firstOrFail();

        $storeCoords = [
            'lat' => CheckoutService::STORE_LAT,
            'lng' => CheckoutService::STORE_LNG,
        ];

        $defaultDest = [
            'lat' => $transaction->destination_lat ?? -6.9398000,
            'lng' => $transaction->destination_lng ?? 107.7252000,
        ];

        return view('kurir.delivery', compact('transaction', 'storeCoords', 'defaultDest'));
    }

    public function updateLocation(Request $request, $id)
    {
        $validated = $request->validate([
            'courier_lat' => 'required|numeric|between:-90,90',
            'courier_lng' => 'required|numeric|between:-180,180',
            'estimated_arrival' => 'nullable|string|max:100',
            'order_status' => 'nullable|in:diproses,dikirim,selesai',
            'log_note' => 'nullable|string|max:255',
        ]);

        $user = Auth::user();
        $transaction = Transaction::where('id', $id)
            ->where('courier_id', $user->id)
            ->firstOrFail();

        if (($validated['order_status'] ?? null) === 'selesai') {
            $destLat = (float) ($transaction->destination_lat ?? -6.9398000);
            $destLng = (float) ($transaction->destination_lng ?? 107.7252000);
            $distMeters = app(CheckoutService::class)->calculateHaversineKm(
                (float) $validated['courier_lat'],
                (float) $validated['courier_lng'],
                $destLat,
                $destLng
            ) * 1000;

            if ($distMeters > 10) {
                return response()->json([
                    'success' => false,
                    'message' => 'Posisi GPS kurir belum berada di titik lokasi pemesan.',
                ], 422);
            }
        }

        $oldStatus = $transaction->order_status;

        $updateData = [
            'courier_lat' => $validated['courier_lat'],
            'courier_lng' => $validated['courier_lng'],
            'courier_name' => $user->name,
            'courier_phone' => $user->phone ?? '081221315946',
            'courier_vehicle' => $user->vehicle_type ?? 'motor',
            'courier_updated_at' => now(),
        ];

        if (!empty($validated['estimated_arrival'])) {
            $updateData['estimated_arrival'] = $validated['estimated_arrival'];
        }

        if (!empty($validated['order_status'])) {
            $updateData['order_status'] = $validated['order_status'];
        }

        $transaction->update($updateData);

        if (!empty($validated['order_status']) && $validated['order_status'] !== $oldStatus) {
            $title = match ($validated['order_status']) {
                'dikirim' => 'Kurir Berangkat Mengantar',
                'selesai' => 'Pesanan Telah Diterima Pelanggan',
                default => 'Pembaruan Status Pengantaran',
            };
            $desc = $validated['log_note'] ?? match ($validated['order_status']) {
                'dikirim' => "Kurir {$user->name} sedang dalam perjalanan menuju alamat Anda.",
                'selesai' => "Pesanan telah diserahkan oleh kurir {$user->name}. Terima kasih!",
                default => "Status diperbarui oleh kurir {$user->name}.",
            };

            OrderStatusLog::create([
                'transaction_id' => $transaction->id,
                'status' => $validated['order_status'],
                'title' => $title,
                'description' => $desc,
            ]);

            app(\App\Services\WebPushService::class)->notifyTrackingUpdate(
                $transaction,
                $title,
                $desc,
                $validated['order_status']
            );

            if ($transaction->customer_email) {
                try {
                    \Illuminate\Support\Facades\Mail::to($transaction->customer_email)->send(new \App\Mail\OrderStatusUpdated($transaction));
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Gagal kirim email update kurir: ' . $e->getMessage());
                }
            }
        } elseif (!empty($validated['log_note'])) {
            OrderStatusLog::create([
                'transaction_id' => $transaction->id,
                'status' => $transaction->order_status,
                'title' => 'Catatan Kurir (' . $user->name . ')',
                'description' => $validated['log_note'],
            ]);

            app(\App\Services\WebPushService::class)->notifyTrackingUpdate(
                $transaction,
                'Catatan Kurir (' . $user->name . ')',
                $validated['log_note'],
                'note-' . time()
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Lokasi pengantaran diperbarui.',
            'order_status' => $transaction->order_status,
            'updated_at' => $transaction->courier_updated_at->format('H:i:s'),
        ]);
    }

    public function completeDelivery($id)
    {
        $user = Auth::user();
        $transaction = Transaction::where('id', $id)
            ->where('courier_id', $user->id)
            ->firstOrFail();

        $destLat = (float) ($transaction->destination_lat ?? -6.9398000);
        $destLng = (float) ($transaction->destination_lng ?? 107.7252000);
        $hasArrived = false;
        if ($transaction->courier_lat !== null && $transaction->courier_lng !== null) {
            $distMeters = app(CheckoutService::class)->calculateHaversineKm(
                (float) $transaction->courier_lat,
                (float) $transaction->courier_lng,
                $destLat,
                $destLng
            ) * 1000;
            $hasArrived = $distMeters <= 10;
        }

        if (!$hasArrived) {
            return redirect()->route('kurir.delivery.show', $transaction->id)
                ->with('error', 'Posisi GPS kurir harus tiba di titik lokasi pemesan terlebih dahulu.');
        }

        if ($transaction->order_status !== 'selesai') {
            $transaction->update([
                'order_status' => 'selesai',
                'courier_name' => $user->name,
                'courier_phone' => $user->phone ?? '081221315946',
                'courier_updated_at' => now(),
            ]);

            OrderStatusLog::create([
                'transaction_id' => $transaction->id,
                'status' => 'selesai',
                'title' => 'Pesanan Telah Diterima Pelanggan',
                'description' => "Pesanan telah diserahkan oleh kurir {$user->name}. Terima kasih!",
            ]);

            app(\App\Services\WebPushService::class)->notifyTrackingUpdate(
                $transaction,
                'Pesanan Telah Diterima Pelanggan',
                "Pesanan telah diserahkan oleh kurir {$user->name}. Yuk beri rating & ulasan!",
                'selesai'
            );

            if ($transaction->customer_email) {
                try {
                    \Illuminate\Support\Facades\Mail::to($transaction->customer_email)->send(new \App\Mail\OrderStatusUpdated($transaction));
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Gagal kirim email selesai kurir: ' . $e->getMessage());
                }
            }
        }

        return redirect()->route('kurir.dashboard')->with('success', "Pengantaran {$transaction->invoice_number} berhasil dikonfirmasi selesai!");
    }
}

