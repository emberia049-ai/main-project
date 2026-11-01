<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RefundEntitlement extends Model
{
    protected $guarded = ['*'];
    protected $casts = ['net_minor' => 'string', 'eligible_until' => 'immutable_datetime', 'verified_at' => 'immutable_datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Saved refund entitlements are immutable.'));
        static::deleting(fn () => throw new \LogicException('Preserve refund entitlement history.'));
    }
}
