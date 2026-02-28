@echo off
REM Install WSL 2 for Docker Desktop
REM Must be run as Administrator

echo ========================================
echo   WSL 2 Installation for Docker
echo ========================================
echo.
echo This script will install WSL 2 (Windows Subsystem for Linux)
echo which is required for Docker Desktop.
echo.
echo IMPORTANT: This must be run as Administrator!
echo.
pause

REM Check if running as administrator
net session >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: This script must be run as Administrator!
    echo.
    echo Right-click this file and select "Run as administrator"
    pause
    exit /b 1
)

echo Installing WSL 2...
echo.

REM Install WSL
wsl --install

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ========================================
    echo   WSL 2 Installation Started
    echo ========================================
    echo.
    echo IMPORTANT: You must restart your computer!
    echo.
    echo After restart:
    echo   1. WSL will complete installation
    echo   2. Install Docker Desktop
    echo   3. Run check-docker.bat to verify
    echo.
    echo Restart now? (Y/N)
    choice /C YN /N
    if errorlevel 2 goto :no_restart
    if errorlevel 1 goto :do_restart
) else (
    echo.
    echo ERROR: WSL installation failed!
    echo.
    echo Try these steps manually:
    echo   1. Open PowerShell as Administrator
    echo   2. Run: wsl --install
    echo   3. Restart your computer
    echo.
)

pause
exit /b 0

:do_restart
echo.
echo Restarting computer in 10 seconds...
echo Press Ctrl+C to cancel
timeout /t 10
shutdown /r /t 0
exit /b 0

:no_restart
echo.
echo Please restart your computer manually when ready.
pause
exit /b 0
