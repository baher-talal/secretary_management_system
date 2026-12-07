<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ModuleAccess
{
    /**
     * module:tasks          → requires tasks.view
     * module:tasks.create   → requires exactly that permission
     * (no parameter)        → the {module} route parameter, view permission
     */
    public function handle(Request $request, Closure $next, ?string $permission = null)
    {
        $permission ??= $request->route('module');
        if ($permission && ! str_contains($permission, '.')) $permission .= '.view';

        abort_unless($permission && $request->user()?->hasPermission($permission), 403, 'ليس لديك صلاحية لهذا الإجراء');
        return $next($request);
    }
}
