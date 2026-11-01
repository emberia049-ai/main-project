<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RefundAllocationSnapshot extends Model
{
    protected $guarded = ['*'];
    protected $casts = [
        'gross_minor' => 'string',
        'discount_minor' => 'string',
        'tax_minor' => 'string',
        'shipping_minor' => 'string',
        'net_minor' => 'string',
        'unit_net_minor' => 'array',
        'eligible_until' => 'immutable_datetime',
        'verified_at' => 'immutable_datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Refund allocation snapshots are immutable.'));
        static::deleting(fn () => throw new \LogicException('Preserve refund allocation history.'));
    }
}
