@echo off
REM Setup verification script for Windows

echo ========================================
echo   Development Sandbox Setup Checker
echo ========================================
echo.

REM Check Docker
echo [1/5] Checking Docker...
docker --version >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo   ✓ Docker is installed
    docker --version
) else (
    echo   ✗ Docker is NOT installed
    echo   Please install Docker Desktop from https://www.docker.com/
    goto :error
)
echo.

REM Check Docker is running
echo [2/5] Checking if Docker is running...
docker ps >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo   ✓ Docker is running
) else (
    echo   ✗ Docker is NOT running
    echo   Please start Docker Desktop
    goto :error
)
echo.

REM Check .env file
echo [3/5] Checking .env file...
if exist .env (
    echo   ✓ .env file exists
) else (
    echo   ✗ .env file NOT found
    echo   Please copy .env.example to .env
    echo   Run: copy .env.example .env
    goto :error
)
echo.

REM Check ports
echo [4/5] Checking if ports are available...
netstat -ano | findstr ":8080" >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo   ⚠ Port 8080 is in use
) else (
    echo   ✓ Port 8080 is available
)

netstat -ano | findstr ":3306" >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo   ⚠ Port 3306 is in use
) else (
    echo   ✓ Port 3306 is available
)
echo.

REM Check directory structure
echo [5/5] Checking directory structure...
if exist docker\ (
    echo   ✓ docker/ directory exists
) else (
    echo   ✗ docker/ directory missing
    goto :error
)

if exist projects\ (
    echo   ✓ projects/ directory exists
) else (
    echo   ✗ projects/ directory missing
    goto :error
)
echo.

echo ========================================
echo   ✓ Setup verification complete!
echo ========================================
echo.
echo You're ready to start the sandbox.
echo Run: start.bat
echo.
pause
exit /b 0

:error
echo.
echo ========================================
echo   ✗ Setup verification failed!
echo ========================================
echo.
echo Please fix the issues above and try again.
echo.
pause
exit /b 1
