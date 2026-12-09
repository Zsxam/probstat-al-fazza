<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiningTable extends Model
{
    use HasFactory;

    protected $fillable = [
        'nomor_meja',
        'slug',
        'kapasitas',
        'lokasi',
        'status',
        'tipe_pesanan',
        'catatan',
    ];

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'table_number', 'nomor_meja');
    }

    public function activeOrders()
    {
        return $this->transactions()
            ->where('order_type', 'qr')
            ->whereIn('order_status', ['baru', 'dikonfirmasi', 'diproses', 'siap_disajikan']);
    }
}
