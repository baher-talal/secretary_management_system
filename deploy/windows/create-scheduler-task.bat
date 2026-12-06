@echo off
REM Creates a Windows scheduled task that runs run-scheduler.bat every minute (also after reboot). Run as Administrator.
REM Edit SCRIPT to the real location of run-scheduler.bat.
set SCRIPT=C:\laragon\www\secretary\deploy\windows\run-scheduler.bat
schtasks /Create /TN "Secretary Scheduler" /TR "\"%SCRIPT%\"" /SC MINUTE /MO 1 /RU SYSTEM /RL HIGHEST /F
echo.
echo Task created. Check:  schtasks /Query /TN "Secretary Scheduler"
pause
