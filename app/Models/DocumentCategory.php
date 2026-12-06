<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\BelongsToDepartment;
use Illuminate\Database\Eloquent\Model;

class DocumentCategory extends Model
{
    use Auditable, BelongsToDepartment;

    protected $guarded = [];

}
