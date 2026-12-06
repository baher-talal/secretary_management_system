<?php

namespace App\Models;

use App\Support\Phone;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, Auditable;

    protected $fillable = [
        'name', 'employee_number', 'email', 'password', 'role_id', 'department_id', 'phone',
        'extra_permissions', 'revoked_permissions',
        'notify_sound', 'notify_visual', 'notify_appointments', 'notify_tasks', 'notify_chat',
    ];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime', 'password' => 'hashed',
            'extra_permissions' => 'array', 'revoked_permissions' => 'array',
            'notify_sound' => 'boolean', 'notify_visual' => 'boolean',
            'notify_appointments' => 'boolean', 'notify_tasks' => 'boolean', 'notify_chat' => 'boolean',
        ];
    }

    public function setEmailAttribute($value): void
    {
        $this->attributes['email'] = $value ? mb_strtolower(trim($value)) : null;
    }

    public function setPhoneAttribute($value): void
    {
        $this->attributes['phone'] = Phone::normalize($value);
    }

    public function role() { return $this->belongsTo(Role::class); }
    public function department() { return $this->belongsTo(Department::class); }

    /** System administrator: not tied to a department, has every permission, sees every department. */
    public function isAdmin(): bool { return $this->role?->name === 'admin'; }

    /** Effective permissions = role permissions + extra permissions of the user − revoked ones. Admin = ['*']. */
    public function permissionList(): array
    {
        if ($this->isAdmin()) return ['*'];

        $all = array_merge($this->role?->permissions ?? [], $this->extra_permissions ?? []);
        return array_values(array_diff(array_unique($all), $this->revoked_permissions ?? []));
    }

    public function hasPermission(string $permission): bool
    {
        $list = $this->permissionList();
        return in_array('*', $list, true) || in_array($permission, $list, true);
    }

    public function canDo(string $module, string $action): bool { return $this->hasPermission("$module.$action"); }
    public function canAccess(string $module): bool { return $this->hasPermission("$module.view"); }

    /** Roles that see all records of their department (everyone else sees only his own). */
    public function seesAll(): bool { return in_array($this->role?->name, ['admin', 'secretary', 'manager'], true); }

    /** Users a given viewer may see/manage: everyone for admin, otherwise same department and never admins. */
    public function scopeVisibleToUser(Builder $q, self $viewer): Builder
    {
        if ($viewer->isAdmin()) return $q;
        return $q->where('users.department_id', $viewer->department_id ?? 0)
            ->whereHas('role', fn ($r) => $r->where('name', '!=', 'admin'));
    }

    /** Escalation and department-manager rules. Returns an error message or null. */
    public static function extraValidate(array $d, ?int $id): ?string
    {
        $actor = auth()->user();
        $role = isset($d['role_id']) ? Role::find($d['role_id']) : null;

        if ($actor && ! $actor->isAdmin()) {
            if ($role?->name === 'admin') return 'لا يمكنك منح دور مدير النظام';
            if ($role && array_diff($role->sensitivePermissions(), $actor->permissionList())) return 'لا يمكنك منح دور يملك صلاحيات إدارية لا تملكها';
            if (array_diff($d['extra_permissions'] ?? [], $actor->permissionList())) return 'لا يمكنك منح صلاحيات لا تملكها';
        }

        if ($role?->name === 'manager') {
            $dept = isset($d['department_id']) ? Department::find($d['department_id']) : null;
            if (! $dept) return 'يجب تحديد الإدارة لمدير الإدارة';
            if (! $dept->has_manager) return 'هذه الإدارة ليس لها مدير إدارة';
            $exists = static::where('department_id', $dept->id)->where('role_id', $role->id)
                ->when($id, fn ($q) => $q->where('id', '!=', $id))->exists();
            if ($exists) return 'يوجد مدير إدارة لهذه الإدارة بالفعل';
        }
        return null;
    }
}
