@echo off
REM Opens TCP port 80 for the Domain/Private network profiles only (not Public). Run as Administrator.
REM Change PORT if the web server listens on another port (e.g. 8080).
set PORT=80
netsh advfirewall firewall add rule name="Secretary System (HTTP %PORT%)" dir=in action=allow protocol=TCP localport=%PORT% profile=domain,private
echo.
echo Done. Test from another PC:  http://SERVER-IP:%PORT%/up
pause
