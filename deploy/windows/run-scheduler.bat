@echo off
REM Runs the scheduled jobs (appointment/task reminders, daily backup). Started every minute by Task Scheduler.
REM Edit the two paths below.
set PHP=C:\laragon\bin\php\php-8.2\php.exe
set APP=C:\laragon\www\secretary
cd /d "%APP%"
"%PHP%" artisan schedule:run >> storage\logs\scheduler.log 2>&1
