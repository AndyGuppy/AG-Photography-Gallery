@echo off
REM Windows batch script to start the development sandbox

echo ========================================
echo   Multi-Language Development Sandbox
echo ========================================
echo.

REM Check if .env file exists
if not exist .env (
    echo ERROR: .env file not found!
    echo Please copy .env.example to .env and configure your credentials.
    echo.
    echo Run: copy .env.example .env
    echo Then edit .env with your passwords.
    pause
    exit /b 1
)

echo Starting Docker containers...
docker-compose up -d

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ========================================
    echo   Containers started successfully!
    echo ========================================
    echo.
    echo Services available at:
    echo   PHP:         http://localhost:8080
    echo   Python:      http://localhost:5000
    echo   Ruby:        http://localhost:3000
    echo   React:       http://localhost:3001
    echo   Angular:     http://localhost:4200
    echo   phpMyAdmin:  http://localhost:8081
    echo   pgAdmin:     http://localhost:8082
    echo.
    echo To view logs: docker-compose logs -f
    echo To stop:      docker-compose down
    echo.
) else (
    echo.
    echo ERROR: Failed to start containers!
    echo Check Docker is running and try again.
)

pause
