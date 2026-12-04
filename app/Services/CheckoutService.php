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

            // Deteksi otomatis pengiriman Same-Day jika tanggal kirim == hari ini
            $deliveryDate = $customerData['delivery_date'] ?? null;
            $isSameDay = ($orderType === 'online' && !empty($deliveryDate) && $deliveryDate === Carbon::today()->format('Y-m-d'));

            $transactionData = array_merge([
                'invoice_number' => $invoice,
                'total_amount' => $serverGrandTotal,
                'payment_status' => $paymentStatus,
                'order_type' => $orderType,
                'order_status' => ($orderType === 'kasir') ? 'selesai' : 'baru',
                'payment_method' => $paymentMethod,
                'amount_paid' => $amountPaid,
                'change_amount' => $changeAmount,
                'is_sameday' => $isSameDay,
                'estimated_arrival' => $isSameDay ? 'Same-Day (Estimasi 30-60 menit setelah diproses)' : null,
                'token' => $token,
            ], $customerData);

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

    public function handleMidtransCallback($notification)
    {
        DB::beginTransaction();
        try {
            $this->configureMidtrans();

            $notif = new \Midtrans\Notification();

            $transaction = $notif->transaction_status;
            $type = $notif->payment_type;
            $order_id = $notif->order_id;
            $fraud = $notif->fraud_status;

            $transaksi = Transaction::where('invoice_number', $order_id)->lockForUpdate()->first();
            
            if (!$transaksi) {
                throw new Exception('Transaksi tidak ditemukan.');
            }

            $wasAlreadySuccess = ($transaksi->payment_status === 'success');

            if ($transaction == 'capture') {
                if ($type == 'credit_card') {
                    if ($fraud == 'challenge') {
                        $transaksi->update(['payment_status' => 'pending']);
                    } else {
                        $transaksi->update(['payment_status' => 'success', 'payment_method' => $type, 'amount_paid' => (int) $notif->gross_amount]);
                        // Kurangi stok setelah pembayaran kartu kredit dikonfirmasi sukses (idempoten)
                        if (!$wasAlreadySuccess && $transaksi->order_type == 'online') {
                            $this->kurangiStokOnline($transaksi, $order_id);
                        }
                        if (!$wasAlreadySuccess) {
                            $this->recordStatusLog($transaksi, $transaksi->order_status, 'Pembayaran Lunas (' . strtoupper($type) . ')', 'Pembayaran melalui Midtrans telah berhasil dikonfirmasi.');
                        }
                    }
                }
            } else if ($transaction == 'settlement') {
                $transaksi->update(['payment_status' => 'success', 'payment_method' => $type, 'amount_paid' => (int) $notif->gross_amount]);
                // Kurangi stok setelah pembayaran online dikonfirmasi settlement (sukses, idempoten)
                if (!$wasAlreadySuccess && $transaksi->order_type == 'online') {
                    $this->kurangiStokOnline($transaksi, $order_id);
                }
                if (!$wasAlreadySuccess) {
                    $this->recordStatusLog($transaksi, $transaksi->order_status, 'Pembayaran Lunas (' . strtoupper(str_replace('_', ' ', $type)) . ')', 'Pembayaran melalui Midtrans telah berhasil dikonfirmasi.');
                }
            } else if ($transaction == 'pending') {
                $transaksi->update(['payment_status' => 'pending']);
            } else if ($transaction == 'deny' || $transaction == 'expire' || $transaction == 'cancel') {
                $transaksi->update(['payment_status' => 'failed']);
                $this->recordStatusLog($transaksi, 'gagal', 'Pembayaran Dibatalkan / Kedaluwarsa', 'Transaksi dibatalkan atau melewati batas waktu pembayaran.');
            }

            if ($transaksi->customer_email && in_array($transaksi->payment_status, ['success', 'failed'])) {
                try {
                    $linkInvoice = config('app.url') . '/checkout/invoice/' . $transaksi->invoice_number . '?token=' . $transaksi->token;
                    $emailTemplate = ($transaksi->payment_status == 'success') ? 'emails.invoice-paid' : 'emails.invoice';
                    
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
