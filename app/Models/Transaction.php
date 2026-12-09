<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'user_id',
        'courier_id',
        'customer_name',
        'table_number',
        'customer_email',
        'customer_phone', 
        'delivery_address',
        'delivery_date',
        'shipping_method',
        'shipping_cost',
        'shipping_distance_km',
        'expedition_service',
        'tracking_number',
        'is_sameday',
        'estimated_arrival',
        'courier_name',
        'courier_phone',
        'courier_vehicle',
        'courier_rating',
        'courier_review',
        'courier_lat',
        'courier_lng',
        'destination_lat',
        'destination_lng',
        'courier_updated_at',
        'notes',
        'order_type',
        'total_amount',
        'payment_status',
        'order_status', 
        'custom_details',
        'payment_method',
        'amount_paid',
        'change_amount',
        'snap_token',
        'token',
    ];

    protected $casts = [
        'is_sameday' => 'boolean',
        'shipping_cost' => 'integer',
        'shipping_distance_km' => 'float',
        'courier_lat' => 'float',
        'courier_lng' => 'float',
        'destination_lat' => 'float',
        'destination_lng' => 'float',
        'courier_updated_at' => 'datetime',
    ];

    public function courier()
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function details()
    {
        return $this->hasMany(TransactionDetail::class, 'transaction_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'transaction_id');
    }

    public function pushSubscriptions()
    {
        return $this->hasMany(OrderPushSubscription::class, 'transaction_id');
    }

    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class, 'transaction_id')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Kode panggil pendek untuk disebutkan pelanggan di kasir (misal: MRK-29 / KLP-04).
     */
    public function getShortCodeAttribute(): string
    {
        $inv = (string) ($this->invoice_number ?? '');

        // Format baru: QR-YYYYMMDD-HHMMSS-ABC-01 -> ABC-01
        if (preg_match('/^QR-\d{8}-\d{6}-([A-Z0-9]{3}-\d{2,4})$/', $inv, $m)) {
            return $m[1];
        }

        // Format lama: QR-YYYYMMDD-HHMMSS-ABC -> ABC-MM (ambil 2 digit menit agar tetap ringkas seperti MRK-29)
        if (preg_match('/^QR-\d{8}-\d{2}(\d{2})\d{2}-([A-Z0-9]{3})$/', $inv, $m)) {
            return $m[2] . '-' . $m[1];
        }

        return strlen($inv) > 8 ? substr($inv, -6) : $inv;
    }

    /**
     * Format tanggal Bahasa Indonesia: "4 Des 2026, 00.41"
     */
    public function getFormattedDateAttribute(): string
    {
        if (!$this->created_at) {
            return '-';
        }

        $bulanIndo = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $dt = $this->created_at;
        $bulan = $bulanIndo[(int) $dt->format('n')] ?? $dt->format('M');

        return $dt->format('j') . ' ' . $bulan . ' ' . $dt->format('Y, H.i');
    }

    /**
     * Scope pencarian pesanan QR berdasarkan invoice lengkap, kode pendek (baru & lama), meja, atau nama.
     */
    public function scopeWhereMatchesQrSearch($query, string $rawSearch)
    {
        $search = trim($rawSearch);
        if ($search === '') {
            return $query;
        }

        $cleanCode = preg_replace('/^kode\s*:\s*/i', '', $search);

        return $query->where(function ($q) use ($search, $cleanCode) {
            $q->where('invoice_number', 'like', '%' . $search . '%')
                ->orWhere('table_number', 'like', '%' . $search . '%')
                ->orWhere('customer_name', 'like', '%' . $search . '%');

            if ($cleanCode !== $search && $cleanCode !== '') {
                $q->orWhere('invoice_number', 'like', '%' . $cleanCode . '%');
            }

            // Dukungan pencarian kode pendek pada data lama (QR-YYYYMMDD-HHMMSS-ABC -> ABC-MM)
            if (preg_match('/^([A-Za-z0-9]{3})-(\d{2})$/', $cleanCode, $m)) {
                $alpha = strtoupper($m[1]);
                $mm = $m[2];
                $q->orWhere('invoice_number', 'like', 'QR-%-__' . $mm . '__-' . $alpha);
            }
        });
    }
}
