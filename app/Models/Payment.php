<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'payment_number',
        'payment_method',
        'amount',
        'status',
        'reference_number',
        'payment_details',
        'processed_at'
    ];

    protected $casts = [
        'payment_details' => 'json',
        'processed_at' => 'datetime'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
