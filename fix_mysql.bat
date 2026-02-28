@echo off
echo === MySQL Fix Script ===
echo.

cd /d "C:\Users\andre\Downloads\xampp\xampp\mysql\bin"

echo Step 1: Stopping any MySQL processes...
taskkill /F /IM mysqld.exe 2>nul
timeout /t 2 /nobreak >nul

echo Step 2: Starting MySQL with skip-grant-tables...
start "" mysqld.exe --skip-grant-tables --skip-networking

timeout /t 5 /nobreak >nul

echo Step 3: MySQL should now be running
echo.
echo You can now:
echo 1. Go to XAMPP Control Panel
echo 2. Click "Stop" for MySQL (to stop the skip-grant version)
echo 3. Click "Start" for MySQL (to start normally)
echo.
echo Or run: php rebuild_database.php
echo.
pause
