@echo off
REM Windows batch script to stop the development sandbox

echo Stopping Docker containers...
docker-compose down

if %ERRORLEVEL% EQU 0 (
    echo.
    echo Containers stopped successfully!
) else (
    echo.
    echo ERROR: Failed to stop containers!
)

pause
