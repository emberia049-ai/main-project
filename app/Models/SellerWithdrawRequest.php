<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\PreventDemoModeChanges;

class SellerWithdrawRequest extends Model
{
    use PreventDemoModeChanges;

    protected $fillable = ['user_id', 'amount', 'message', 'status', 'viewed'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
