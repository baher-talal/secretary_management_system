<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** A department user only ever sees rows of his own department. System admins see everything. */
class DepartmentScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $u = auth()->user();
        if ($u && ! $u->isAdmin()) {
            $builder->where($model->getTable().'.department_id', $u->department_id ?? 0);
        }
    }
}
