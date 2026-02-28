#!/bin/bash
###############################################################################
# Deployment Script for Image Gallery CMS
# 
# This script prepares the application for deployment to a production server.
# It handles file cleanup, permission setting, and configuration.
#
# Usage: ./deploy/deploy_to_server.sh [--skip-cleanup]
###############################################################################

set -e  # Exit on error

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
SKIP_CLEANUP=false

# Parse arguments
for arg in "$@"; do
    case $arg in
        --skip-cleanup)
            SKIP_CLEANUP=true
            shift
            ;;
    esac
done

echo "==================================="
echo "Image Gallery CMS - Deployment Tool"
echo "==================================="
echo ""

# Check if we're in the right directory
if [ ! -f "$PROJECT_ROOT/composer.json" ]; then
    echo "Error: composer.json not found. Are you in the project root?"
    exit 1
fi

cd "$PROJECT_ROOT"

# Step 1: Clean up development files
if [ "$SKIP_CLEANUP" = false ]; then
    echo "Step 1: Cleaning up development files..."
    echo "----------------------------------------"
    php deploy/cleanup_dev_files.php
    echo ""
else
    echo "Step 1: Skipping cleanup (--skip-cleanup flag set)"
    echo ""
fi

# Step 2: Install production dependencies
echo "Step 2: Installing production dependencies..."
echo "----------------------------------------------"
if command -v composer &> /dev/null; then
    composer install --no-dev --optimize-autoloader
    echo "✓ Composer dependencies installed"
else
    echo "⚠ Warning: Composer not found. Please run 'composer install --no-dev' manually"
fi
echo ""

# Step 3: Create necessary directories
echo "Step 3: Creating required directories..."
echo "----------------------------------------"
mkdir -p public/admin/uploads/media
mkdir -p logs
mkdir -p config
echo "✓ Directories created"
echo ""

# Step 4: Set file permissions (Linux/Unix only)
if [[ "$OSTYPE" == "linux-gnu"* ]] || [[ "$OSTYPE" == "darwin"* ]]; then
    echo "Step 4: Setting file permissions..."
    echo "-----------------------------------"
    
    # Set directory permissions
    find . -type d -exec chmod 755 {} \;
    
    # Set file permissions
    find . -type f -exec chmod 644 {} \;
    
    # Make scripts executable
    chmod +x deploy/*.sh 2>/dev/null || true
    
    # Set writable permissions for uploads and logs
    chmod -R 775 public/admin/uploads
    chmod -R 775 logs
    
    echo "✓ Permissions set"
    echo ""
else
    echo "Step 4: Skipping permissions (Windows detected)"
    echo "Please set permissions manually on your server"
    echo ""
fi

# Step 5: Check for .env file
echo "Step 5: Checking configuration..."
echo "----------------------------------"
if [ ! -f ".env" ]; then
    echo "⚠ Warning: .env file not found"
    echo "Creating .env from .env.example..."
    cp .env.example .env
    echo "✓ .env file created"
    echo "⚠ IMPORTANT: Edit .env with your production settings!"
else
    echo "✓ .env file exists"
fi
echo ""

# Step 6: Create deployment package info
echo "Step 6: Creating deployment info..."
echo "------------------------------------"
cat > DEPLOYMENT_INFO.txt << EOF
Image Gallery CMS - Deployment Package
Generated: $(date)

=== Installation Instructions ===

1. Upload all files to your web server
   - Recommended: Upload to a directory like /var/www/html/gallery

2. Configure your web server
   - Point document root to: public/
   - Enable mod_rewrite (Apache) or equivalent
   - See .htaccess for Apache configuration

3. Set file permissions (Linux/Unix)
   chmod -R 755 .
   chmod -R 775 public/admin/uploads
   chmod -R 775 logs

4. Configure database settings
   - Edit .env file with your database credentials
   - Ensure MySQL/MariaDB is installed and running

5. Install database
   php deploy/install_database.php

6. Access your site
   - Public site: http://your-domain/
   - Admin panel: http://your-domain/admin/login.php
   - Default login: admin / admin123
   - CHANGE PASSWORD IMMEDIATELY!

=== Server Requirements ===

- PHP 7.4 or higher
- MySQL 8.0+ or MariaDB 10.5+
- PHP Extensions:
  * PDO and PDO_MySQL
  * GD or ImageMagick
  * EXIF
  * mbstring
  * fileinfo
  * curl
- Apache with mod_rewrite OR Nginx with URL rewriting
- FFmpeg (optional, for video support)

=== Directory Structure ===

/config         - Configuration files
/public         - Web-accessible files (document root)
/src            - Application source code
/vendor         - Composer dependencies
/logs           - Application logs (writable)
/uploads        - Uploaded media files (writable)

=== Security Notes ===

1. Change default admin password immediately
2. Keep .env file secure (not web-accessible)
3. Regularly update dependencies
4. Monitor logs for suspicious activity
5. Use HTTPS in production
6. Set proper file permissions

=== Support ===

For issues or questions, refer to:
- README.md
- SETUP_INSTRUCTIONS.md

EOF

echo "✓ Deployment info created: DEPLOYMENT_INFO.txt"
echo ""

# Step 7: Create archive (optional)
echo "Step 7: Creating deployment archive..."
echo "---------------------------------------"
ARCHIVE_NAME="image-gallery-cms-$(date +%Y%m%d-%H%M%S).tar.gz"

if command -v tar &> /dev/null; then
    echo "Creating archive: $ARCHIVE_NAME"
    
    tar -czf "../$ARCHIVE_NAME" \
        --exclude='node_modules' \
        --exclude='.git' \
        --exclude='.vscode' \
        --exclude='tests' \
        --exclude='*.log' \
        --exclude='public/admin/uploads/*' \
        -C .. "$(basename "$PROJECT_ROOT")"
    
    echo "✓ Archive created: ../$ARCHIVE_NAME"
    echo "  Size: $(du -h "../$ARCHIVE_NAME" | cut -f1)"
else
    echo "⚠ tar command not found. Skipping archive creation."
fi
echo ""

# Final summary
echo "==================================="
echo "Deployment Preparation Complete!"
echo "==================================="
echo ""
echo "Next steps:"
echo "1. Review DEPLOYMENT_INFO.txt for installation instructions"
echo "2. Edit .env with production database credentials"
echo "3. Upload files to your server"
echo "4. Run: php deploy/install_database.php on the server"
echo "5. Access admin panel and change default password"
echo ""
echo "Archive location: ../$ARCHIVE_NAME"
echo ""
