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
}
