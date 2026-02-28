@echo off
REM One-time script to move dev-sandbox to network share

echo ========================================
echo   Move Dev Sandbox to Network Share
echo ========================================
echo.
echo This will copy the entire dev-sandbox to:
echo \\GuppyTV\Dev_Ops\dev-sandbox
echo.
echo WARNING: This may take several minutes!
echo.
pause

REM Check if network path is accessible
if not exist \\GuppyTV\Dev_Ops\ (
    echo ERROR: Network path \\GuppyTV\Dev_Ops\ not accessible!
    echo.
    echo Please ensure:
    echo   1. GuppyTV computer is online
    echo   2. Dev_Ops share exists
    echo   3. You have write permissions
    echo.
    pause
    exit /b 1
)

REM Create destination folder
if not exist \\GuppyTV\Dev_Ops\dev-sandbox\ (
    echo Creating destination folder...
    mkdir \\GuppyTV\Dev_Ops\dev-sandbox
)

echo.
echo Copying files to network...
echo This may take a while...
echo.

robocopy "%~dp0." "\\GuppyTV\Dev_Ops\dev-sandbox" /E /COPYALL /R:3 /W:5 /XD .git node_modules /XF .env

if %ERRORLEVEL% LEQ 7 (
    echo.
    echo ========================================
    echo   Copy Complete!
    echo ========================================
    echo.
    echo Dev sandbox has been copied to:
    echo \\GuppyTV\Dev_Ops\dev-sandbox
    echo.
    echo IMPORTANT NEXT STEPS:
    echo.
    echo 1. Copy .env.example to .env on the network:
    echo    copy \\GuppyTV\Dev_Ops\dev-sandbox\.env.example \\GuppyTV\Dev_Ops\dev-sandbox\.env
    echo.
    echo 2. Edit the network .env file with your passwords
    echo.
    echo 3. On each PC, you can either:
    echo    a) Work directly from \\GuppyTV\Dev_Ops\dev-sandbox
    echo    b) Copy to local drive for better performance
    echo.
    echo 4. Read NETWORK_SETUP.md for detailed instructions
    echo.
) else (
    echo.
    echo ERROR: Copy failed with error code %ERRORLEVEL%
)

pause
