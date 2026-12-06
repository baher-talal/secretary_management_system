<?php

namespace App\Traits;

use App\Models\Department;
use App\Models\Scopes\DepartmentScope;

trait BelongsToDepartment
{
    public static function bootBelongsToDepartment(): void
    {
        static::addGlobalScope(new DepartmentScope);

        static::creating(function ($m) {
            $u = auth()->user();
            if (! $m->department_id && $u && $u->department_id) {
                $m->department_id = $u->department_id;
            }
        });
    }

    public function department() { return $this->belongsTo(Department::class); }
}
