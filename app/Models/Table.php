<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Table extends Model
{
    protected $fillable = [
        'outlet_id',
        'name',
        'qr_code',
        'capacity',
        'status',
        'location',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
