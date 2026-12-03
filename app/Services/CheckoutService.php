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

                $qty = isset($item['quantity']) ? (int) $item['quantity'] : (isset($item['qty']) ? (int) $item['qty'] : 1);

                if ($product->stok < $qty) {
                    throw new Exception('Stok ' . $product->nama . ' tidak mencukupi! Sisa stok: ' . $product->stok);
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

            // Catat log status awal untuk fitur Tracking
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

    /**
     * Proses Self-Order (Pesan Mandiri di Toko ala McD Kiosk / QR Gacoan)
     */
    public function processSelfOrder(array $items, array $customerData, string $paymentChoice = 'cash_kasir')
    {
        DB::beginTransaction();
        try {
            if (empty($items)) {
                throw new Exception('Keranjang pesanan masih kosong!');
            }

            $invoice = 'KIO-' . date('YmdHis') . rand(10, 99);
            $queueNumber = $this->generateQueueNumber();
            $serverGrandTotal = 0;
            $validItems = [];

            foreach ($items as $item) {
                $product = Product::where('id', $item['id'])->lockForUpdate()->first();
                if (!$product) {
                    throw new Exception('Salah satu produk tidak ditemukan.');
                }

                $qty = (int) ($item['quantity'] ?? $item['qty'] ?? 1);
                if ($qty < 1) {
                    throw new Exception('Jumlah item minimal 1.');
                }

                if ($product->stok < $qty) {
                    throw new Exception('Stok ' . $product->nama . ' tidak mencukupi! Sisa stok: ' . $product->stok);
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
            $diningOption = $customerData['dining_option'] ?? 'dine-in';
            $tableNumber = ($diningOption === 'dine-in' && !empty($customerData['table_number'])) ? $customerData['table_number'] : null;

            $paymentMethod = ($paymentChoice === 'midtrans') ? 'Midtrans (Self-Order)' : 'Cash (Bayar di Kasir)';
            $addressLabel = $diningOption === 'dine-in'
                ? ('Makan di Tempat' . ($tableNumber ? ' - Meja ' . $tableNumber : ''))
                : 'Bawa Pulang (Take Away)';

            $transaction = Transaction::create([
                'invoice_number' => $invoice,
                'user_id' => null,
                'customer_name' => $customerData['customer_name'],
                'customer_phone' => $customerData['customer_phone'] ?? null,
                'delivery_address' => $addressLabel,
                'delivery_date' => Carbon::today()->format('Y-m-d'),
                'is_sameday' => true,
                'estimated_arrival' => 'Estimasi siap 5 - 15 menit',
                'notes' => $customerData['notes'] ?? '-',
                'order_type' => 'self-order',
                'queue_number' => $queueNumber,
                'dining_option' => $diningOption,
                'table_number' => $tableNumber,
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
            }

            $initialDesc = ($paymentChoice === 'midtrans')
                ? "Nomor Antrean {$queueNumber}. Silakan selesaikan pembayaran QRIS/E-Wallet."
                : "Nomor Antrean {$queueNumber}. Silakan tunjukkan nomor antrean ini ke kasir untuk pembayaran tunai.";

            $this->recordStatusLog($transaction, 'baru', 'Pesanan Mandiri Dibuat (' . $queueNumber . ')', $initialDesc);

            $snapToken = null;
            if ($paymentChoice === 'midtrans') {
                $this->configureMidtrans();
                $params = [
                    'transaction_details' => [
                        'order_id' => $invoice,
                        'gross_amount' => (int) $serverGrandTotal,
                    ],
                    'customer_details' => [
                        'first_name' => $customerData['customer_name'],
                        'phone' => $customerData['customer_phone'] ?? '',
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
                'queue_number' => $queueNumber,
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
     * Konfirmasi pembayaran tunai di Kasir POS untuk pesanan Self-Order
     */
    public function confirmSelfOrderCashPayment(Transaction $transaction, int $amountPaid, int $cashierUserId)
    {
        DB::beginTransaction();
        try {
            $tx = Transaction::where('id', $transaction->id)->lockForUpdate()->firstOrFail();

            if ($tx->order_type !== 'self-order') {
                throw new Exception('Transaksi ini bukan pesanan mandiri (Self-Order).');
            }
            if ($tx->payment_status === 'success') {
                throw new Exception('Pesanan ini sudah dibayar sebelumnya.');
            }
            if ($tx->payment_status === 'failed') {
                throw new Exception('Pesanan ini sudah dibatalkan.');
            }
            if ($amountPaid < $tx->total_amount) {
                throw new Exception('Nominal uang diterima kurang dari total tagihan (Rp ' . number_format($tx->total_amount, 0, ',', '.') . ').');
            }

            $details = TransactionDetail::where('transaction_id', $tx->id)->get();
            foreach ($details as $detail) {
                $product = Product::where('id', $detail->product_id)->lockForUpdate()->first();
                if (!$product) {
                    throw new Exception('Salah satu produk sudah tidak tersedia.');
                }
                if ($product->stok < $detail->qty) {
                    throw new Exception('Stok ' . $product->nama . ' tidak mencukupi! Sisa stok: ' . $product->stok);
                }
                $product->decrement('stok', $detail->qty);

                InventoryLog::create([
                    'product_id' => $product->id,
                    'tipe' => 'keluar',
                    'jumlah' => $detail->qty,
                    'keterangan' => 'Terjual Self-Order Cash (' . $tx->invoice_number . ' / ' . $tx->queue_number . ')',
                ]);
            }

            $changeAmount = $amountPaid - $tx->total_amount;
            $tx->update([
                'user_id' => $cashierUserId,
                'payment_status' => 'success',
                'order_status' => 'diproses',
                'payment_method' => 'Cash (Kasir)',
                'amount_paid' => $amountPaid,
                'change_amount' => $changeAmount,
            ]);

            $this->recordStatusLog(
                $tx,
                'diproses',
                'Pembayaran Tunai Diterima & Sedang Disiapkan',
                "Pembayaran tunai sebesar Rp " . number_format($amountPaid, 0, ',', '.') . " telah dikonfirmasi di kasir. Pesanan antrean {$tx->queue_number} sedang disiapkan."
            );

            DB::commit();

            return [
                'success' => true,
                'transaction' => $tx,
                'message' => 'Pembayaran Self-Order ' . $tx->queue_number . ' berhasil dikonfirmasi!',
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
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
                'dining_option' => empty($data['delivery_address']) ? 'pickup' : 'delivery',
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
                        $updateFields = [
                            'payment_status' => 'success',
                            'payment_method' => $type,
                            'amount_paid' => (int) $notif->gross_amount,
                        ];
                        if ($transaksi->order_type === 'self-order' && $transaksi->order_status === 'baru') {
                            $updateFields['order_status'] = 'diproses';
                        }
                        $transaksi->update($updateFields);

                        if (!$wasAlreadySuccess && in_array($transaksi->order_type, ['online', 'self-order'])) {
                            $this->kurangiStokOnline($transaksi, $order_id);
                        }
                        if (!$wasAlreadySuccess) {
                            $this->recordStatusLog($transaksi, $transaksi->order_status, 'Pembayaran Lunas (' . strtoupper($type) . ')', 'Pembayaran melalui Midtrans telah berhasil dikonfirmasi.');
                        }
                    }
                }
            } else if ($transaction == 'settlement') {
                $updateFields = [
                    'payment_status' => 'success',
                    'payment_method' => $type,
                    'amount_paid' => (int) $notif->gross_amount,
                ];
                if ($transaksi->order_type === 'self-order' && $transaksi->order_status === 'baru') {
                    $updateFields['order_status'] = 'diproses';
                }
                $transaksi->update($updateFields);

                if (!$wasAlreadySuccess && in_array($transaksi->order_type, ['online', 'self-order'])) {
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

    public function generateQueueNumber(): string
    {
        $todayCount = Transaction::whereDate('created_at', Carbon::today())
            ->whereNotNull('queue_number')
            ->lockForUpdate()
            ->count();

        return 'A-' . str_pad((string) ($todayCount + 1), 3, '0', STR_PAD_LEFT);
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

        if (app()->environment('local')) {
            Config::$curlOptions = [
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_SSL_VERIFYPEER => 0,
                CURLOPT_HTTPHEADER     => [], 
            ];
        }
    }

    private function kurangiStokOnline($transaksi, $order_id)
    {
        $details = TransactionDetail::where('transaction_id', $transaksi->id)->get();
        $label = $transaksi->order_type === 'self-order' ? 'Terjual Self-Order' : 'Terjual Online';

        foreach ($details as $detail) {
            $product = Product::find($detail->product_id);
            if ($product) {
                $product->decrement('stok', $detail->qty);

                InventoryLog::create([
                    'product_id' => $product->id,
                    'tipe'       => 'keluar',
                    'jumlah'     => $detail->qty,
                    'keterangan' => $label . ' (' . $order_id . ')',
                ]);
            }
        }
    }
}
