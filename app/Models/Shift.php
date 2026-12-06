<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\BelongsToDepartment;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use Auditable, BelongsToDepartment;

    protected $guarded = [];
    public function user() { return $this->belongsTo(User::class); }
}
