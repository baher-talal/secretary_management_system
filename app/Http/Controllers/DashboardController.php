<?php

namespace App\Http\Controllers;

use App\Models\{Appointment, Task};
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        return view('dashboard', [
            // ongoing + next 14 days, grouped by day
            'upcoming' => Appointment::visibleTo($u)->with('user')->where('status', 'scheduled')
                ->where('ends_at', '>=', now())->where('starts_at', '<=', now()->addDays(14))
                ->orderBy('starts_at')->limit(15)->get()->groupBy(fn ($a) => $a->starts_at->toDateString()),
            'tasks' => Task::visibleTo($u)->whereNull('parent_id')->where('status', '!=', 'done')
                ->where('assigned_to', $u->id)->orderBy('due_date')->limit(6)->get(),
        ]);
    }
}
