<?php

namespace App\Support;

use Carbon\Carbon;

/** Arabic day / relative-time labels (independent of the PHP/Carbon locale data). */
class ArDate
{
    private const DAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    private const MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    /** اليوم / غداً / الخميس 5 ديسمبر */
    public static function day(Carbon $d): string
    {
        if ($d->isToday()) return 'اليوم';
        if ($d->isTomorrow()) return 'غداً';
        return self::DAYS[$d->dayOfWeek].' '.$d->day.' '.self::MONTHS[$d->month - 1];
    }

    /** الخميس 5 ديسمبر 2026 */
    public static function full(Carbon $d): string
    {
        return self::DAYS[$d->dayOfWeek].' '.$d->day.' '.self::MONTHS[$d->month - 1].' '.$d->year;
    }

    /** "بعد 25 دقيقة" / "بعد 3 ساعات" / "بعد 2 يوم" */
    public static function until(Carbon $to, ?Carbon $from = null): string
    {
        $minutes = (int) floor(($from ?? now())->diffInMinutes($to, false));
        if ($minutes <= 0) return 'الآن';
        if ($minutes < 60) return 'بعد '.$minutes.' دقيقة';
        if ($minutes < 1440) return 'بعد '.intdiv($minutes, 60).' ساعة';
        return 'بعد '.intdiv($minutes, 1440).' يوم';
    }
}
