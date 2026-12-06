<?php

namespace App\Support;

use App\Models\User;

/** Validation rules and input → database mapping of a module (shared by forms and Excel import). */
class ModuleSchema
{
    public static function rules(array $c, ?int $id): array
    {
        $rules = [];
        foreach ($c['fields'] as $name => $f) {
            $rule = ($id === null && isset($f['rules_create'])) ? $f['rules_create'] : ($f['rules'] ?? 'nullable');
            $rules[$name] = str_replace('{id}', $id ?? 'NULL', $rule);
            if (($f['type'] ?? '') === 'permissions') $rules[$name.'.*'] = 'in:'.implode(',', Permissions::all());
        }
        return $rules;
    }

    /** Phone numbers and e-mails are stored in one normalised form. */
    public static function normalize(array $input, array $c): array
    {
        foreach ($c['fields'] as $name => $f) {
            if (empty($f['normalize']) || ! isset($input[$name]) || $input[$name] === '' || ! is_string($input[$name])) continue;
            $input[$name] = $f['normalize'] === 'phone' ? Phone::normalize($input[$name]) : mb_strtolower(trim($input[$name]));
        }
        return $input;
    }

    /**
     * Converts submitted input into database columns.
     * $partial = only the fields present in $input (used by the importer to keep columns that are not in the file).
     */
    public static function data(array $input, array $c, User $actor, bool $partial = false): array
    {
        $data = [];
        foreach ($c['fields'] as $name => $f) {
            if ($partial && ! array_key_exists($name, $input)) continue;

            $type = $f['type'] ?? 'text';
            $value = $input[$name] ?? null;

            if ($type === 'checkbox') { $data[$name] = filter_var($value, FILTER_VALIDATE_BOOLEAN); continue; }
            if ($type === 'permissions') { $data[$name] = array_values((array) ($value ?? [])); continue; }
            if ($type === 'password' && ($value === null || $value === '')) continue; // keep the old password

            $data[$name] = $value === '' ? null : $value;
        }

        // department users can only write inside their own department
        if (! empty($c['tenant']) && ! $actor->isAdmin()) $data['department_id'] = $actor->department_id;
        // employees can only create/edit records for themselves
        if (! empty($c['force_own']) && ! $actor->seesAll()) $data[$c['force_own']] = $actor->id;

        return $data;
    }

    /** Short column title used in Excel (label without the explanation in brackets / after a dash). */
    public static function header(array $f): string
    {
        return trim(preg_replace('/\s*[\(—].*$/u', '', $f['label']));
    }

    /** Fields that can travel through Excel (permission matrices cannot). */
    public static function excelFields(array $c, bool $forImport): array
    {
        return array_filter($c['fields'], function ($f) use ($forImport) {
            $type = $f['type'] ?? 'text';
            if ($type === 'permissions') return false;
            return $forImport || $type !== 'password';
        });
    }
}
