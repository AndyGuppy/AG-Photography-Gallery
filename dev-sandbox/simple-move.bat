@echo off
REM Simple move script - uses xcopy instead of robocopy

echo ========================================
echo   Simple Move to Network Share
echo ========================================
echo.
echo This will copy dev-sandbox to:
echo \\GuppyTV\Dev_Ops\dev-sandbox
echo.
pause

REM Get the current directory
set SOURCE=%~dp0

echo Source: %SOURCE%
echo Target: \\GuppyTV\Dev_Ops\dev-sandbox
echo.
echo Copying files...
echo.

xcopy "%SOURCE%*.*" "\\GuppyTV\Dev_Ops\dev-sandbox\" /E /I /H /Y

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ========================================
    echo   Copy Complete!
    echo ========================================
    echo.
    echo Files copied to: \\GuppyTV\Dev_Ops\dev-sandbox
    echo.
    echo Next steps:
    echo 1. cd \\GuppyTV\Dev_Ops\dev-sandbox
    echo 2. copy .env.example .env
    echo 3. notepad .env
    echo 4. start.bat
    echo.
) else (
    echo.
    echo ERROR: Copy failed!
    echo.
    echo Try these alternatives:
    echo 1. Map network drive first: net use Z: \\GuppyTV\Dev_Ops
    echo 2. Copy using Windows Explorer
    echo 3. Check network connection
    echo.
)

pause
