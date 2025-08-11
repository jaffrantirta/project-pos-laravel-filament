<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Outlet extends Model
{
    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'type',
        'email',
        'phone',
        'address',
        'latitude',
        'longitude',
        'status',
        'settings',
    ];

    protected $casts = [
        'settings' => 'json',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
