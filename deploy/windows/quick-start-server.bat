@echo off
REM FOR TESTING ONLY: starts PHP's built-in server reachable from other PCs on the network.
REM For daily use install Apache/Nginx (see docs/DEPLOYMENT.md). Edit the paths/port as needed.
set PHP=C:\laragon\bin\php\php-8.2\php.exe
set APP=C:\laragon\www\secretary
set PORT=8080
cd /d "%APP%"
echo Open from any PC in the company:  http://THIS-PC-IP:%PORT%
"%PHP%" artisan serve --host=0.0.0.0 --port=%PORT%
