<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryTransaction extends Model
{
    protected $fillable = [
        'product_id',
        'outlet_id',
        'user_id',
        'type',
        'quantity_before',
        'quantity_changed',
        'quantity_after',
        'unit_cost',
        'reference_id',
        'notes',
    ];

    protected $casts = [
        'type' => 'string',
        'quantity_before' => 'integer',
        'quantity_changed' => 'integer',
        'quantity_after' => 'integer',
        'unit_cost' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
