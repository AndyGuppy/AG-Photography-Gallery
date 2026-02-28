@echo off
echo Stopping Apache...
taskkill /F /IM httpd.exe 2>nul
timeout /t 2 /nobreak >nul

echo Starting Apache...
cd /d "C:\Users\andre\Downloads\xampp\xampp"
start "" "apache\bin\httpd.exe"

echo Apache restarted!
echo FFmpeg should now be available.
pause
