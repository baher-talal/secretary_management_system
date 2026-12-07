<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function index() { return view('calendar'); }

    /** JSON feed for FullCalendar (employees get their own appointments only). */
    public function events(Request $r)
    {
        $from = $r->query('start') ? \Carbon\Carbon::parse($r->query('start')) : now()->subMonth();
        $to = $r->query('end') ? \Carbon\Carbon::parse($r->query('end')) : now()->addMonths(2);

        $events = Appointment::visibleTo($r->user())->where('status', '!=', 'cancelled')->whereBetween('starts_at', [$from, $to])->get()
            ->map(fn ($a) => ['title' => $a->title, 'start' => $a->starts_at->toIso8601String(), 'end' => $a->ends_at->toIso8601String(),
                'url' => route('module.edit', ['appointments', $a->id])]);

        return response()->json($events);
    }

    /** iCalendar feed so it can be opened from Google/Outlook/Apple calendars. */
    public function ics(Request $r)
    {
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Secretary System//AR', 'CALSCALE:GREGORIAN', 'X-WR-CALNAME:Secretary'];
        foreach (Appointment::visibleTo($r->user())->where('status', 'scheduled')->get() as $a) {
            array_push($lines,
                'BEGIN:VEVENT',
                'UID:appointment-'.$a->id.'@secretary',
                'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
                'DTSTART:'.$a->starts_at->copy()->utc()->format('Ymd\THis\Z'),
                'DTEND:'.$a->ends_at->copy()->utc()->format('Ymd\THis\Z'),
                'SUMMARY:'.addcslashes($a->title, ",;\\"),
                'LOCATION:'.addcslashes((string) $a->location, ",;\\"),
                'END:VEVENT');
        }
        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines), 200, ['Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="secretary.ics"']);
    }
}
