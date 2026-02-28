@echo off
REM ###########################################################################
REM Deployment Script for Image Gallery CMS (Windows)
REM 
REM This script prepares the application for deployment to a production server.
REM It handles file cleanup and configuration.
REM
REM Usage: deploy\deploy_to_server.bat [skip-cleanup]
REM ###########################################################################

setlocal enabledelayedexpansion

set SKIP_CLEANUP=0
if "%1"=="skip-cleanup" set SKIP_CLEANUP=1

echo ===================================
echo Image Gallery CMS - Deployment Tool
echo ===================================
echo.

REM Check if we're in the right directory
if not exist "composer.json" (
    echo Error: composer.json not found. Are you in the project root?
    exit /b 1
)

REM Step 1: Clean up development files
if %SKIP_CLEANUP%==0 (
    echo Step 1: Cleaning up development files...
    echo ----------------------------------------
    php deploy\cleanup_dev_files.php
    echo.
) else (
    echo Step 1: Skipping cleanup
    echo.
)

REM Step 2: Install production dependencies
echo Step 2: Installing production dependencies...
echo ----------------------------------------------
where composer >nul 2>nul
if %ERRORLEVEL% EQU 0 (
    call composer install --no-dev --optimize-autoloader
    echo [32m✓ Composer dependencies installed[0m
) else (
    echo [33m⚠ Warning: Composer not found. Please run 'composer install --no-dev' manually[0m
)
echo.

REM Step 3: Create necessary directories
echo Step 3: Creating required directories...
echo ----------------------------------------
if not exist "public\admin\uploads\media" mkdir public\admin\uploads\media
if not exist "logs" mkdir logs
if not exist "config" mkdir config
echo [32m✓ Directories created[0m
echo.

REM Step 4: Check for .env file
echo Step 4: Checking configuration...
echo ----------------------------------
if not exist ".env" (
    echo [33m⚠ Warning: .env file not found[0m
    echo Creating .env from .env.example...
    copy .env.example .env >nul
    echo [32m✓ .env file created[0m
    echo [33m⚠ IMPORTANT: Edit .env with your production settings![0m
) else (
    echo [32m✓ .env file exists[0m
)
echo.

REM Step 5: Create deployment package info
echo Step 5: Creating deployment info...
echo ------------------------------------
(
echo Image Gallery CMS - Deployment Package
echo Generated: %date% %time%
echo.
echo === Installation Instructions ===
echo.
echo 1. Upload all files to your web server
echo    - Recommended: Upload to a directory like /var/www/html/gallery
echo.
echo 2. Configure your web server
echo    - Point document root to: public/
echo    - Enable mod_rewrite ^(Apache^) or equivalent
echo    - See .htaccess for Apache configuration
echo.
echo 3. Set file permissions ^(Linux/Unix^)
echo    chmod -R 755 .
echo    chmod -R 775 public/admin/uploads
echo    chmod -R 775 logs
echo.
echo 4. Configure database settings
echo    - Edit .env file with your database credentials
echo    - Ensure MySQL/MariaDB is installed and running
echo.
echo 5. Install database
echo    php deploy/install_database.php
echo.
echo 6. Access your site
echo    - Public site: http://your-domain/
echo    - Admin panel: http://your-domain/admin/login.php
echo    - Default login: admin / admin123
echo    - CHANGE PASSWORD IMMEDIATELY!
echo.
echo === Server Requirements ===
echo.
echo - PHP 7.4 or higher
echo - MySQL 8.0+ or MariaDB 10.5+
echo - PHP Extensions:
echo   * PDO and PDO_MySQL
echo   * GD or ImageMagick
echo   * EXIF
echo   * mbstring
echo   * fileinfo
echo   * curl
echo - Apache with mod_rewrite OR Nginx with URL rewriting
echo - FFmpeg ^(optional, for video support^)
echo.
echo === Directory Structure ===
echo.
echo /config         - Configuration files
echo /public         - Web-accessible files ^(document root^)
echo /src            - Application source code
echo /vendor         - Composer dependencies
echo /logs           - Application logs ^(writable^)
echo /uploads        - Uploaded media files ^(writable^)
echo.
echo === Security Notes ===
echo.
echo 1. Change default admin password immediately
echo 2. Keep .env file secure ^(not web-accessible^)
echo 3. Regularly update dependencies
echo 4. Monitor logs for suspicious activity
echo 5. Use HTTPS in production
echo 6. Set proper file permissions
echo.
echo === Support ===
echo.
echo For issues or questions, refer to:
echo - README.md
echo - SETUP_INSTRUCTIONS.md
) > DEPLOYMENT_INFO.txt

echo [32m✓ Deployment info created: DEPLOYMENT_INFO.txt[0m
echo.

REM Step 6: Create ZIP archive (if 7-Zip is available)
echo Step 6: Creating deployment archive...
echo ---------------------------------------
set ARCHIVE_NAME=image-gallery-cms-%date:~-4%%date:~-10,2%%date:~-7,2%-%time:~0,2%%time:~3,2%%time:~6,2%.zip
set ARCHIVE_NAME=%ARCHIVE_NAME: =0%

where 7z >nul 2>nul
if %ERRORLEVEL% EQU 0 (
    echo Creating archive: %ARCHIVE_NAME%
    7z a -tzip "..\%ARCHIVE_NAME%" . -xr!node_modules -xr!.git -xr!.vscode -xr!tests -xr!*.log -xr!public\admin\uploads\* >nul
    echo [32m✓ Archive created: ..\%ARCHIVE_NAME%[0m
) else (
    echo [33m⚠ 7-Zip not found. Skipping archive creation.[0m
    echo You can manually create a ZIP file of the project directory.
)
echo.

REM Final summary
echo ===================================
echo Deployment Preparation Complete!
echo ===================================
echo.
echo Next steps:
echo 1. Review DEPLOYMENT_INFO.txt for installation instructions
echo 2. Edit .env with production database credentials
echo 3. Upload files to your server
echo 4. Run: php deploy/install_database.php on the server
echo 5. Access admin panel and change default password
echo.
if exist "..\%ARCHIVE_NAME%" (
    echo Archive location: ..\%ARCHIVE_NAME%
    echo.
)

pause
