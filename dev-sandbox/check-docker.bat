@echo off
REM Check if Docker is installed and running

echo ========================================
echo   Docker Installation Checker
echo ========================================
echo.

REM Check if Docker is installed
echo [1/4] Checking if Docker is installed...
docker --version >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo   ✓ Docker is installed
    docker --version
) else (
    echo   ✗ Docker is NOT installed
    echo.
    echo   Please install Docker Desktop:
    echo   1. Go to: https://www.docker.com/products/docker-desktop/
    echo   2. Download Docker Desktop for Windows
    echo   3. Run the installer as Administrator
    echo   4. Restart your computer
    echo   5. Run this script again
    echo.
    echo   See INSTALL_DOCKER.md for detailed instructions
    pause
    exit /b 1
)
echo.

REM Check if Docker Compose is available
echo [2/4] Checking Docker Compose...
docker compose version >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo   ✓ Docker Compose is available
    docker compose version
) else (
    echo   ✗ Docker Compose not found
    echo   This is included with Docker Desktop
    echo   Try restarting Docker Desktop
)
echo.

REM Check if Docker daemon is running
echo [3/4] Checking if Docker is running...
docker ps >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo   ✓ Docker is running
) else (
    echo   ✗ Docker is NOT running
    echo.
    echo   Please start Docker Desktop:
    echo   1. Press Windows Key
    echo   2. Type "Docker Desktop"
    echo   3. Click to open
    echo   4. Wait for whale icon in system tray
    echo   5. Run this script again
    pause
    exit /b 1
)
echo.

REM Check Docker info
echo [4/4] Docker System Information...
docker info 2>nul | findstr "Server Version"
docker info 2>nul | findstr "Operating System"
docker info 2>nul | findstr "Total Memory"
docker info 2>nul | findstr "CPUs"
echo.

echo ========================================
echo   ✓ Docker is ready!
echo ========================================
echo.
echo You can now start the dev sandbox:
echo   cd \\GuppyTV\Dev_Ops\dev-sandbox
echo   start.bat
echo.

pause
