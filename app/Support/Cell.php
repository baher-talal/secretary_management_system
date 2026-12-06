<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Cell
{
    /** Text shown in index tables. */
    public static function show($row, string $col, array $f): string
    {
        if (isset($f['relation'])) {
            $r = $row->{$f['relation']['name']};
            return $r ? (string) $r->{$f['relation']['show']} : '—';
        }
        $v = $row->{$col};
        if ($v === null || $v === '') return '—';
        return match ($f['type'] ?? 'text') {
            'select' => $f['options'][$v] ?? $v,
            'datetime' => $v instanceof CarbonInterface ? $v->format('Y-m-d H:i') : (string) $v,
            'date' => $v instanceof CarbonInterface ? $v->format('Y-m-d') : (string) $v,
            'time' => substr((string) $v, 0, 5),
            'permissions' => is_array($v) ? count($v).' عنصر' : (string) $v,
            'checkbox' => $v ? 'نعم' : 'لا',
            'password' => '••••',
            default => (string) $v,
        };
    }

    /** Options for select inputs: [value => label]. */
    public static function options(array $f): array
    {
        if (isset($f['relation'])) {
            $model = $f['relation']['model'];
            $viewer = auth()->user();
            $q = $model::query();
            if ($model === \App\Models\User::class) $q->visibleToUser($viewer);
            $q->orderBy($f['relation']['show']);

            // a non-admin may not hand out admin or roles with system-level permissions he does not hold
            if ($model === \App\Models\Role::class && ! $viewer->isAdmin()) {
                $mine = $viewer->permissionList();
                return $q->where('name', '!=', 'admin')->get()
                    ->filter(fn ($r) => ! array_diff($r->sensitivePermissions(), $mine))
                    ->pluck($f['relation']['show'], 'id')->all();
            }
            return $q->pluck($f['relation']['show'], 'id')->all();
        }
        return $f['options'] ?? [];
    }

    /** Value placed into form inputs. */
    public static function input($row, string $name, array $f)
    {
        if ($row->exists) {
            $v = $row->{$name};
        } else {
            $v = $f['default'] ?? null;
            if ($v === '@me') $v = auth()->id();
        }
        if ($v instanceof CarbonInterface) {
            return $v->format(($f['type'] ?? '') === 'date' ? 'Y-m-d' : 'Y-m-d\TH:i');
        }
        if (($f['type'] ?? '') === 'time' && $v) return substr((string) $v, 0, 5);
        return $v;
    }

    /** Permission checkboxes grouped by module; with "only_mine" a non-admin only sees permissions he holds himself. */
    public static function permissionGroups(array $f): array
    {
        $mine = auth()->user()->permissionList();
        $limit = ($f['only_mine'] ?? false) && ! in_array('*', $mine, true);

        $groups = [];
        foreach (config('permissions') as $module => $m) {
            $items = [];
            foreach ($m['actions'] as $action => $label) {
                $perm = $module.'.'.$action;
                if (! $limit || in_array($perm, $mine, true)) $items[$perm] = $label;
            }
            if ($items) $groups[] = ['label' => $m['label'], 'items' => $items];
        }
        return $groups;
    }
}
