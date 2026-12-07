<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use Auditable;

    protected $guarded = [];
    protected $casts = ['floor' => 'integer'];

    public function sector() { return $this->belongsTo(Sector::class); }
}
