<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportCaseProgress extends Model
{
    protected $table='support_case_progress';
    protected $guarded=['*'];
    public function getNextUpdateAtAttribute($value) { return $this->utcDate($value); }
    public function getEscalatedAtAttribute($value) { return $this->utcDate($value); }
    public function owner() { return $this->belongsTo(User::class,'owner_id'); }
    private function utcDate($value) { return $value ? ($value instanceof \DateTimeInterface ? \Carbon\CarbonImmutable::instance($value)->utc() : \Carbon\CarbonImmutable::parse($value,'UTC')) : null; }
}
