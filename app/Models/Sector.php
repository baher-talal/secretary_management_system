<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

/** A sector groups several departments (e.g. the Operations sector links the General and Admin departments). */
class Sector extends Model
{
    use Auditable;

    protected $guarded = [];

    public function departments() { return $this->hasMany(Department::class); }
}
