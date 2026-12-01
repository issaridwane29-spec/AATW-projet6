<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Scan extends Model
{
    protected $table = 'scans';

    public $timestamps = false;

    protected $fillable = [
        'qr_id',
        'scanned_at',
        'ip_address',
        'country',
        'city',
        'bloque',
    ];

    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
            'bloque' => 'boolean',
        ];
    }

    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(QrCode::class, 'qr_id');
    }
}