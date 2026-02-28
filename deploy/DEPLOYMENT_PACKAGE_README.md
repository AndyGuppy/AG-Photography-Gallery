# Image Gallery CMS - Deployment Package

## Overview

This deployment package contains everything needed to deploy the Image Gallery CMS to a production server. The package includes automated scripts for database installation, code cleanup, and server deployment.

## Package Contents

```
deploy/
├── README.md                      # Comprehensive deployment guide
├── DEPLOYMENT_CHECKLIST.md        # Step-by-step deployment checklist
├── DEPLOYMENT_PACKAGE_README.md   # This file
├── REFACTORING_NOTES.md           # Code quality and refactoring notes
├── install_database.php           # Database installation script
├── cleanup_dev_files.php          # Development file cleanup script
├── analyze_duplicates.php         # Code duplication analyzer
├── deploy_to_server.sh            # Linux/Mac deployment script
└── deploy_to_server.bat           # Windows deployment script
```

## Quick Start

### 1. Prepare for Deployment (Local Machine)

```bash
# Run the deployment script
./deploy/deploy_to_server.sh

# This will:
# - Clean up development files
# - Install production dependencies
# - Create deployment archive
# - Generate deployment documentation
```

### 2. Upload to Server

```bash
# Upload the generated archive
scp ../image-gallery-cms-*.tar.gz user@server:/var/www/

# Extract on server
ssh user@server
cd /var/www
tar -xzf image-gallery-cms-*.tar.gz
```

### 3. Configure and Install

```bash
# Configure environment
cp .env.example .env
nano .env  # Edit with your settings

# Install database
php deploy/install_database.php

# Set permissions
chmod -R 775 public/admin/uploads
chmod -R 775 logs
```

### 4. Access Your Site

- **Public Site:** http://your-domain.com/
- **Admin Panel:** http://your-domain.com/admin/login.php
- **Default Login:** admin / admin123
- **⚠️ CHANGE PASSWORD IMMEDIATELY!**

## Detailed Documentation

### For Complete Deployment Instructions
See: `deploy/README.md`

### For Step-by-Step Checklist
See: `deploy/DEPLOYMENT_CHECKLIST.md`

### For Code Quality Notes
See: `deploy/REFACTORING_NOTES.md`

## Scripts Usage

### Database Installation

```bash
php deploy/install_database.php
```

Creates database structure and default admin user. Safe to run multiple times (uses `IF NOT EXISTS`).

### Cleanup Development Files

```bash
# Preview what will be deleted
php deploy/cleanup_dev_files.php --dry-run

# Actually delete files
php deploy/cleanup_dev_files.php
```

Removes test files, debug scripts, and development documentation.

### Analyze Code Duplicates

```bash
php deploy/analyze_duplicates.php
```

Analyzes codebase for duplicate functions and refactoring opportunities.

### Full Deployment Preparation

```bash
# Linux/Mac
./deploy/deploy_to_server.sh

# Windows
deploy\deploy_to_server.bat

# Skip cleanup step
./deploy/deploy_to_server.sh --skip-cleanup
```

Complete deployment preparation including cleanup, dependency installation, and archive creation.

## Server Requirements

### Minimum Requirements
- **PHP:** 7.4 or higher
- **Database:** MySQL 8.0+ or MariaDB 10.5+
- **Web Server:** Apache 2.4+ or Nginx 1.18+
- **Disk Space:** 500MB minimum
- **Memory:** 256MB PHP memory limit

### Required PHP Extensions
- PDO, PDO_MySQL
- GD or ImageMagick
- EXIF, mbstring, fileinfo
- curl, json, session

### Optional
- FFmpeg (for video support)
- ImageMagick (for RAW image support)

## Configuration

### Environment Variables (.env)

```env
# Database
DB_HOST=localhost
DB_PORT=3306
DB_NAME=image_gallery_cms
DB_USER=your_user
DB_PASS=your_password

# Application
APP_ENV=production
APP_DEBUG=false

# Session
SESSION_TIMEOUT=1800

# Upload Limits
MAX_IMAGE_SIZE=52428800
MAX_VIDEO_SIZE=104857600
```

### Web Server Configuration

**Apache (.htaccess included):**
- Ensure mod_rewrite is enabled
- Document root should point to `public/`

**Nginx:**
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/gallery/public;
    index index.php;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

## Security Checklist

- [ ] Change default admin password
- [ ] Configure strong database password
- [ ] Ensure .env is not web-accessible
- [ ] Set proper file permissions
- [ ] Enable HTTPS with SSL certificate
- [ ] Disable PHP display_errors in production
- [ ] Enable PHP error logging
- [ ] Set up firewall rules
- [ ] Configure regular backups

## Troubleshooting

### Database Connection Failed
```bash
# Check MySQL is running
sudo systemctl status mysql

# Test connection
mysql -u username -p database_name
```

### Permission Denied
```bash
# Fix ownership
sudo chown -R www-data:www-data /var/www/gallery

# Fix permissions
sudo chmod -R 775 public/admin/uploads
sudo chmod -R 775 logs
```

### 500 Internal Server Error
```bash
# Check error logs
sudo tail -f /var/log/apache2/error.log
sudo tail -f /var/log/php7.4-fpm.log
```

### Upload Not Working
```bash
# Check PHP settings
php -i | grep -E 'upload_max_filesize|post_max_size'

# Increase in php.ini
upload_max_filesize = 50M
post_max_size = 50M
```

## Backup and Restore

### Backup Database
```bash
mysqldump -u username -p image_gallery_cms > backup_$(date +%Y%m%d).sql
```

### Backup Uploads
```bash
tar -czf uploads_backup_$(date +%Y%m%d).tar.gz public/admin/uploads/
```

### Restore Database
```bash
mysql -u username -p image_gallery_cms < backup_20240101.sql
```

### Restore Uploads
```bash
tar -xzf uploads_backup_20240101.tar.gz
```

## Support and Documentation

### Documentation Files
- `README.md` - Project overview
- `SETUP_INSTRUCTIONS.md` - Local setup guide
- `deploy/README.md` - Deployment guide
- `deploy/DEPLOYMENT_CHECKLIST.md` - Deployment checklist
- `deploy/REFACTORING_NOTES.md` - Code quality notes

### Getting Help
1. Check error logs: `logs/error.log`
2. Review server logs: `/var/log/apache2/` or `/var/log/nginx/`
3. Verify requirements are met
4. Check file permissions
5. Review configuration files

## Post-Deployment

### Immediate Actions
1. Login to admin panel
2. Change default password
3. Test image upload
4. Test all critical features
5. Configure backups
6. Set up monitoring

### Regular Maintenance
- Monitor error logs weekly
- Update dependencies monthly
- Test backups monthly
- Review security logs
- Update SSL certificates

## Version Information

- **Application:** Image Gallery CMS
- **PHP Version Required:** 7.4+
- **Database Version Required:** MySQL 8.0+ / MariaDB 10.5+
- **Package Generated:** [Date from deployment script]

## License

See LICENSE file in project root.

---

**For detailed deployment instructions, see `deploy/README.md`**

**For step-by-step checklist, see `deploy/DEPLOYMENT_CHECKLIST.md`**
