<?php

namespace App\Console\Commands;

use App\Models\{Appointment, Task};
use App\Services\Notifier;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'secretary:reminders';
    protected $description = 'Send appointment reminders and overdue task alerts (in-app notifications)';

    public function handle(): int
    {
        // runs without a logged-in user, so department scopes do not apply here
        Appointment::with('user')->where('status', 'scheduled')->whereNull('reminded_at')
            ->whereBetween('starts_at', [now(), now()->addDay()])->get()
            ->each(function (Appointment $a) {
                if (now()->diffInMinutes($a->starts_at, false) <= $a->reminder_minutes) {
                    Notifier::push($a->user, 'تذكير بموعد', $a->title.' — '.$a->starts_at->format('H:i'),
                        route('module.edit', ['appointments', $a->id]), 'appointment');
                    $a->forceFill(['reminded_at' => now()])->saveQuietly();
                }
            });

        Task::with('assignee')->where('status', '!=', 'done')->whereNull('overdue_notified_at')->whereNull('parent_id')
            ->whereDate('due_date', '<', today())->get()
            ->each(function (Task $t) {
                Notifier::push($t->assignee, 'مهمة متأخرة', $t->title, route('tasks.show', $t->id), 'task');
                $t->forceFill(['overdue_notified_at' => now()])->saveQuietly();
            });

        return self::SUCCESS;
    }
}
