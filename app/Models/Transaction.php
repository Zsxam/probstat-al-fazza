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
        'customer_name',
        'customer_email',
        'customer_phone', 
        'delivery_address',
        'delivery_date',
        'is_sameday',
        'estimated_arrival',
        'courier_name',
        'courier_phone',
        'courier_lat',
        'courier_lng',
        'destination_lat',
        'destination_lng',
        'courier_updated_at',
        'notes',
        'order_type',
        'queue_number',
        'dining_option',
        'table_number',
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
        'courier_lat' => 'float',
        'courier_lng' => 'float',
        'destination_lat' => 'float',
        'destination_lng' => 'float',
        'courier_updated_at' => 'datetime',
    ];

    public function details()
    {
        return $this->hasMany(TransactionDetail::class, 'transaction_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'transaction_id');
    }

    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class, 'transaction_id')->orderBy('created_at', 'asc')->orderBy('id', 'asc');
    }
}
