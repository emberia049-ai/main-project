<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportAttachment extends Model
{
    protected $guarded = ['*'];
    protected $hidden = ['storage_key', 'sha256'];
}
