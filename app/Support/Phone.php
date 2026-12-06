<?php

namespace App\Support;

/** Mobile numbers: stored normalised, always starting with 0 or + (so they can never collide with an employee number). */
class Phone
{
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) return null;

        $p = preg_replace('/[\s\-\.\(\)]/', '', trim($phone));
        if ($p === '') return null;

        if (str_starts_with($p, '00')) $p = '+'.substr($p, 2);
        if (str_starts_with($p, '+20') && strlen($p) === 13) $p = '0'.substr($p, 3); // +2010... → 010...

        return $p;
    }

    public static function valid(?string $phone): bool
    {
        return $phone !== null && preg_match('/^(\+|0)[0-9]{7,18}$/', $phone) === 1;
    }

    /** Digits-only international number for wa.me links (local numbers get the configured country code). */
    public static function whatsapp(?string $phone): ?string
    {
        $p = self::normalize($phone);
        if (! self::valid($p)) return null;

        return str_starts_with($p, '+') ? substr($p, 1) : config('secretary.country_code', '20').substr($p, 1);
    }
}
