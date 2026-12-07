<?php

namespace App\Support;

class Permissions
{
    public static function catalog(): array
    {
        return config('permissions');
    }

    /** Every valid permission string. */
    public static function all(): array
    {
        $all = [];
        foreach (self::catalog() as $module => $m) {
            foreach (array_keys($m['actions']) as $action) $all[] = "$module.$action";
        }
        return $all;
    }

    /** Permissions of one module, all actions or only the given ones. */
    public static function module(string $module, ?array $actions = null): array
    {
        $actions ??= array_keys(config("permissions.$module.actions", []));
        return array_map(fn ($a) => "$module.$a", $actions);
    }
}
