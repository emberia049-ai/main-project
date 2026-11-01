<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RefundOperation extends Model
{
    protected $guarded = ['*'];
    protected $casts = ['amount_minor' => 'string'];
}
