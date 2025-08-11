<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOutlet extends Model
{
    protected $fillable = [
        'product_id',
        'outlet_id',
        'outlet_price',
        'is_available',
    ];

    protected $casts = [
        'outlet_price' => 'decimal:2',
        'is_available' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
