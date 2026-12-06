<?php

namespace App\Support;

use App\Models\Department;
use Illuminate\Http\Request;

/** Reads config/modules.php for the current user and builds the scoped queries shared by CRUD, export and import. */
class ModuleConfig
{
    /** Module definition for the current user (admin gets a department field, fields may require a permission). */
    public static function get(string $module): array
    {
        $c = config("modules.$module");
        abort_unless($c && isset($c['model']), 404);

        $actor = auth()->user();
        $c['fields'] = array_filter($c['fields'], fn ($f) => empty($f['perm']) || $actor->hasPermission($f['perm']));

        // the system admin chooses the department of department-owned records
        if (! empty($c['tenant']) && $actor->isAdmin()) {
            $c['fields'] = ['department_id' => [
                'label' => 'الإدارة', 'type' => 'select',
                'rules' => $c['tenant'] === 'optional' ? 'nullable|exists:departments,id' : 'required|exists:departments,id',
                'relation' => ['model' => Department::class, 'name' => 'department', 'show' => 'name'],
            ]] + $c['fields'];
            $c['columns'][] = 'department_id';
        }
        return $c;
    }

    /** Base query: department isolation + "employees see only their own rows". */
    public static function query(array $c)
    {
        $u = auth()->user();
        $q = $c['model']::query();

        if ($c['model'] === \App\Models\User::class) $q->visibleToUser($u);
        if (! empty($c['whereNull'])) $q->whereNull($c['whereNull']);
        if (! empty($c['own']) && ! $u->seesAll()) {
            $cols = (array) $c['own'];
            $q->where(function ($w) use ($cols, $u) {
                foreach ($cols as $col) $w->orWhere($col, $u->id);
            });
        }
        return $q;
    }

    /** Filters (query string f_{name}), text search (q) and ordering used by the list and by the Excel export. */
    public static function filtered(array $c, Request $r)
    {
        $q = self::query($c);

        foreach ($c['filters'] ?? [] as $name => $f) {
            if (! empty($f['admin_only']) && ! $r->user()->isAdmin()) continue;
            $v = trim((string) $r->query('f_'.$name));
            if ($v === '') continue;

            $apply = function ($query, string $col) use ($f, $v) {
                $type = $f['type'] ?? 'text';
                if ($type === 'date') $query->whereDate($col, $f['op'] ?? '=', $v);
                elseif ($type === 'text' && ($f['op'] ?? 'like') === 'like') $query->where($col, 'like', "%{$v}%");
                else $query->where($col, '=', $v);
            };

            if (isset($f['via'])) $q->whereHas($f['via'][0], fn ($w) => $apply($w, $f['via'][1]));
            else $apply($q, $f['column']);
        }

        if ($s = trim((string) $r->query('q'))) {
            $q->where(function ($w) use ($c, $s) {
                foreach ($c['search'] ?? [] as $col) $w->orWhere($col, 'like', "%{$s}%");
            });
        }

        isset($c['order']) ? $q->orderBy($c['order'][0], $c['order'][1]) : $q->latest('id');
        return $q;
    }

    /** Relation names to eager load for the displayed columns. */
    public static function with(array $c): array
    {
        return collect($c['fields'])->pluck('relation.name')->filter()->values()->all();
    }
}
