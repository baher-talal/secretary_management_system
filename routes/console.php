<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('secretary:reminders')->everyMinute()->withoutOverlapping();
Schedule::command('secretary:backup')->dailyAt(config('secretary.backup_time', '02:00'));
