<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\BelongsToDepartment;
use Illuminate\Database\Eloquent\Model;

/** Visitor register (interviews and other visits): internal visitors come from inside the company, external from outside. */
class Visitor extends Model
{
    use Auditable, BelongsToDepartment;

    protected $guarded = [];

    protected $casts = ['visit_date' => 'date', 'check_in_at' => 'datetime', 'check_out_at' => 'datetime'];

    public function host() { return $this->belongsTo(User::class, 'host_id'); }
}
