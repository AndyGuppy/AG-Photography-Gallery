@echo off
REM Sync local changes TO network share

echo ========================================
echo   Syncing to Network Share
echo ========================================
echo.
echo Source: %~dp0projects
echo Target: \\GuppyTV\Dev_Ops\dev-sandbox\projects
echo.

REM Check if network path is accessible
if not exist \\GuppyTV\Dev_Ops\dev-sandbox\ (
    echo ERROR: Network path not accessible!
    echo Please check:
    echo   1. GuppyTV is online
    echo   2. You have network access
    echo   3. Dev_Ops share exists
    pause
    exit /b 1
)

echo Syncing files...
robocopy "%~dp0projects" "\\GuppyTV\Dev_Ops\dev-sandbox\projects" /E /COPYALL /XO /R:3 /W:5 /NP /NFL /NDL

if %ERRORLEVEL% LEQ 7 (
    echo.
    echo ========================================
    echo   Sync Complete!
    echo ========================================
    echo.
    echo Your changes have been backed up to the network.
) else (
    echo.
    echo ERROR: Sync failed with error code %ERRORLEVEL%
)

pause
