<?php

namespace App\Support;

use App\Models\{Appointment, Document, DocumentVersion, Task};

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

    /**
     * WhatsApp text for a document: title, a link to the document's actual file
     * (latest version, or the given one), the document page, and the site address.
     * wa.me cannot attach a file directly, so the message carries the file's download link.
     * The download link needs a login (the recipient opens the system first if not signed in).
     */
    public static function document(Document $d, ?DocumentVersion $version = null): string
    {
        $version ??= $d->versions()->first();

        $lines = ['📄 مستند: '.$d->title];
        if ($version) {
            $lines[] = '📎 الملف: '.$version->original_name;
            $lines[] = '⬇️ '.route('documents.download', [$d, $version]);
        } else {
            $lines[] = '🔗 '.route('documents.show', $d->id);
        }
        $lines[] = '🌐 '.rtrim((string) config('app.url'), '/');

        return implode("\n", $lines);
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
