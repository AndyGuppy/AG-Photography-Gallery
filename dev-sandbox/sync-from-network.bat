@echo off
REM Sync FROM network share to local

echo ========================================
echo   Syncing from Network Share
echo ========================================
echo.
echo Source: \\GuppyTV\Dev_Ops\dev-sandbox\projects
echo Target: %~dp0projects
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
robocopy "\\GuppyTV\Dev_Ops\dev-sandbox\projects" "%~dp0projects" /E /COPYALL /XO /R:3 /W:5 /NP /NFL /NDL

if %ERRORLEVEL% LEQ 7 (
    echo.
    echo ========================================
    echo   Sync Complete!
    echo ========================================
    echo.
    echo Your local copy is now up to date.
) else (
    echo.
    echo ERROR: Sync failed with error code %ERRORLEVEL%
)

pause
