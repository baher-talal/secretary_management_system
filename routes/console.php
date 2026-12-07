<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('secretary:reminders')->everyMinute()->withoutOverlapping();

// Automatic backups run at every time in config('secretary.backup_times')
// (default 08:00 and 16:00). To change the times, edit SECRETARY_BACKUP_TIMES
// in .env (comma-separated, 24h, e.g. SECRETARY_BACKUP_TIMES=08:00,16:00)
// or the 'backup_times' key in config/secretary.php.
foreach (config('secretary.backup_times', ['08:00', '16:00']) as $time) {
    Schedule::command('secretary:backup')->dailyAt($time);
}
