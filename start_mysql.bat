@echo off
echo Starting MySQL...
echo.
echo Please start MySQL from XAMPP Control Panel
echo.
echo After MySQL is running, press any key to create the sessions table...
pause
php create_sessions_table.php
pause
