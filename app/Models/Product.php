<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'slug',
        'description',
        'sku',
        'barcode',
        'image',
        'gallery',
        'cost_price',
        'selling_price',
        'type',
        'is_active',
        'track_stock',
        'stock_quantity',
        'min_stock',
        'unit',
        'preparation_time',
        'allergens',
        'nutritional_info',
        'is_alcoholic',
        'alcohol_percentage',
    ];

    protected $casts = [
        'gallery' => 'array',
        'allergens' => 'array',
        'nutritional_info' => 'array',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
