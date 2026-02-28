@echo off
REM Push AG Photography Gallery to GitHub
REM Repository: https://github.com/AndyGuppy

echo ========================================
echo AG Photography Gallery - GitHub Push
echo ========================================
echo.

REM Check if git is installed
git --version >nul 2>&1
if errorlevel 1 (
    echo ERROR: Git is not installed or not in PATH
    echo Please install Git from https://git-scm.com/
    pause
    exit /b 1
)

echo Step 1: Cleaning up development files...
php prepare-for-github.php
if errorlevel 1 (
    echo WARNING: Cleanup script had issues
    pause
)

echo.
echo Step 2: Checking for sensitive files...
if exist .env (
    echo WARNING: .env file exists! This should NOT be committed.
    echo Please delete it or ensure it's in .gitignore
    pause
)

echo.
echo Step 3: Initialize Git repository...
if not exist .git (
    git init
    echo Git repository initialized
) else (
    echo Git repository already exists
)

echo.
echo Step 4: Add all files...
git add .

echo.
echo Step 5: Create initial commit...
git commit -m "Initial commit: AG Photography Gallery v1.0.0" -m "- Multi-format image upload support" -m "- Automatic EXIF extraction (15+ fields)" -m "- Species information enrichment from BTO and Wikipedia" -m "- Sharpness analysis and enhancement" -m "- GPS map visualization" -m "- Dark theme UI" -m "- Comprehensive documentation"

echo.
echo Step 6: Set main branch...
git branch -M main

echo.
echo ========================================
echo MANUAL STEPS REQUIRED:
echo ========================================
echo.
echo 1. Go to: https://github.com/new
echo 2. Repository name: ag-photography-gallery
echo 3. Description: Professional wildlife photography gallery CMS with automatic EXIF extraction and species information enrichment
echo 4. Choose: Public or Private
echo 5. Do NOT initialize with README
echo 6. Click "Create repository"
echo.
echo 7. Then run ONE of these commands:
echo.
echo    For HTTPS (will ask for username/password or token):
echo    git remote add origin https://github.com/AndyGuppy/ag-photography-gallery.git
echo    git push -u origin main
echo.
echo    For SSH (if you have SSH key setup):
echo    git remote add origin git@github.com:AndyGuppy/ag-photography-gallery.git
echo    git push -u origin main
echo.
echo ========================================
echo.

pause
