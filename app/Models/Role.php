<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use Auditable;

    protected $guarded = [];
    protected $casts = ['permissions' => 'array'];

    /** System-level permissions (roles, departments, audit log): only someone who holds them may hand them out. */
    public function sensitivePermissions(): array
    {
        return array_values(array_filter($this->permissions ?? [], fn ($p) => preg_match('/^(roles|departments|audit_logs)\./', $p)));
    }
}
