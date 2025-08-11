<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'type',
        'value',
        'minimum_order',
        'maximum_discount',
        'usage_limit',
        'used_count',
        'is_active',
        'valid_from',
        'valid_until',
        'applicable_outlets',
        'applicable_products',
    ];

    protected $casts = [
        'applicable_outlets' => 'array',
        'applicable_products' => 'array',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
