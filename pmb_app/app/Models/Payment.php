<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'user_id',
        'order_id',
        'jenis_pembayaran',
        'jalur_kode',
        'nominal',
        'snap_token',
        'redirect_url',
        'payment_type',
        'status',
        'paid_at',
        'midtrans_payload',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'paid_at' => 'datetime',
            'midtrans_payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
