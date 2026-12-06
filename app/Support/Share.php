<?php

namespace App\Support;

use App\Models\{Appointment, Document, Task};

/** WhatsApp share links (wa.me). Nothing is sent by the server: the user's WhatsApp opens with the text prepared. */
class Share
{
    public static function url(string $text, ?string $phone = null): string
    {
        $number = $phone ? Phone::whatsapp($phone) : null;
        return 'https://wa.me/'.($number ?? '').'?text='.rawurlencode($text);
    }

    public static function appointment(Appointment $a): string
    {
        $lines = [
            '📅 موعد: '.$a->title,
            '🕒 '.ArDate::full($a->starts_at).' — '.$a->starts_at->format('H:i').' إلى '.$a->ends_at->format('H:i'),
        ];
        if ($a->location) $lines[] = '📍 '.$a->location;
        $lines[] = '🔗 '.route('module.edit', ['appointments', $a->id]);
        return implode("\n", $lines);
    }

    public static function task(Task $t): string
    {
        $lines = ['✅ مهمة: '.$t->title];
        if ($t->due_date) $lines[] = '⏰ الاستحقاق: '.ArDate::full($t->due_date);
        if ($t->assignee) $lines[] = '👤 المكلّف: '.$t->assignee->name;
        $lines[] = '🔗 '.route('tasks.show', $t->id);
        return implode("\n", $lines);
    }

    public static function document(Document $d): string
    {
        return "📄 مستند: {$d->title}\n🔗 ".route('documents.show', $d->id);
    }

    /** Link shown in list pages (config flags "share" / "whatsapp"); null when the row has nothing to share. */
    public static function rowUrl(string $module, $row, array $c): ?string
    {
        if (! empty($c['share'])) {
            return match ($module) {
                'appointments' => self::url(self::appointment($row)),
                'tasks' => self::url(self::task($row)),
                default => null,
            };
        }
        if (! empty($c['whatsapp'])) {
            $number = Phone::whatsapp($row->{$c['whatsapp']});
            return $number ? 'https://wa.me/'.$number : null;
        }
        return null;
    }
}
