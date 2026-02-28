# Complete Deployment Guide - Image Gallery CMS

## 🎯 Overview

This guide provides everything you need to deploy the Image Gallery CMS to a production server. The deployment package includes automated scripts, comprehensive documentation, and code quality analysis.

## 📦 What's Included

### Deployment Scripts
- `deploy/install_database.php` - Automated database setup
- `deploy/cleanup_dev_files.php` - Remove development files
- `deploy/deploy_to_server.sh` - Linux/Mac deployment automation
- `deploy/deploy_to_server.bat` - Windows deployment automation
- `deploy/analyze_duplicates.php` - Code quality analysis
- `deploy/apply_refactoring.php` - Code refactoring utilities

### Documentation
- `deploy/README.md` - Comprehensive deployment guide
- `deploy/DEPLOYMENT_CHECKLIST.md` - Step-by-step checklist
- `deploy/REFACTORING_NOTES.md` - Code quality improvements
- `deploy/DEPLOYMENT_PACKAGE_README.md` - Package overview
- `DEPLOYMENT_SUMMARY.md` - Executive summary
- `QUICK_DEPLOY.txt` - Quick reference card

## 🚀 Quick Start (5 Minutes)

### 1. Prepare Package (Local)
```bash
# Linux/Mac
chmod +x deploy/deploy_to_server.sh
./deploy/deploy_to_server.sh

# Windows
deploy\deploy_to_server.bat
```

### 2. Upload to Server
```bash
scp ../image-gallery-cms-*.tar.gz user@server:/var/www/
```

### 3. Install on Server
```bash
ssh user@server
cd /var/www && tar -xzf image-gallery-cms-*.tar.gz
cd image-gallery-cms
cp .env.example .env && nano .env
php deploy/install_database.php
chmod -R 775 public/admin/uploads logs
```

### 4. Access
- Admin: `http://your-domain.com/admin/login.php`
- Login: `admin` / `admin123`
- **⚠️ CHANGE PASSWORD IMMEDIATELY!**

## 📋 Detailed Deployment Steps

### Phase 1: Pre-Deployment (Local Machine)

#### 1.1 Code Review
```bash
# Analyze code quality
php deploy/analyze_duplicates.php

# Preview cleanup
php deploy/cleanup_dev_files.php --dry-run
```

#### 1.2 Test Locally
- Test all critical features
- Verify database connections
- Check file uploads
- Test authentication

#### 1.3 Prepare Configuration
```bash
# Create production .env
cp .env.example .env.production
nano .env.production
```

Edit these values:
```env
DB_HOST=your_db_host
DB_NAME=image_gallery_cms
DB_USER=your_db_user
DB_PASS=your_secure_password
APP_ENV=production
APP_DEBUG=false
```

#### 1.4 Run Deployment Script
```bash
# This will:
# - Clean up dev files
# - Install production dependencies
# - Set permissions
# - Create deployment archive
./deploy/deploy_to_server.sh
```

### Phase 2: Server Preparation

#### 2.1 Verify Server Requirements
```bash
# Check PHP version
php -v  # Should be 7.4+

# Check MySQL version
mysql --version  # Should be 8.0+

# Check PHP extensions
php -m | grep -E 'pdo|gd|exif|mbstring|fileinfo|curl'
```

#### 2.2 Install Missing Extensions
```bash
# Ubuntu/Debian
sudo apt-get install php-pdo php-mysql php-gd php-exif php-mbstring php-curl

# CentOS/RHEL
sudo yum install php-pdo php-mysqlnd php-gd php-exif php-mbstring php-curl
```

#### 2.3 Configure Web Server

**Apache:**
```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/image-gallery-cms/public
    
    <Directory /var/www/image-gallery-cms/public>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/gallery-error.log
    CustomLog ${APACHE_LOG_DIR}/gallery-access.log combined
</VirtualHost>
```

**Nginx:**
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/image-gallery-cms/public;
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
    
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Phase 3: Deployment

#### 3.1 Upload Files
```bash
# Method 1: SCP
scp ../image-gallery-cms-*.tar.gz user@server:/var/www/

# Method 2: rsync
rsync -avz --exclude 'node_modules' --exclude '.git' \
  ./ user@server:/var/www/image-gallery-cms/

# Method 3: Git
ssh user@server
cd /var/www
git clone your-repo.git image-gallery-cms
cd image-gallery-cms
composer install --no-dev --optimize-autoloader
```

#### 3.2 Extract and Configure
```bash
ssh user@server
cd /var/www
tar -xzf image-gallery-cms-*.tar.gz
cd image-gallery-cms

# Copy production config
cp .env.production .env

# Or create new
cp .env.example .env
nano .env
```

#### 3.3 Install Database
```bash
php deploy/install_database.php
```

Expected output:
```
✓ Connected to MySQL server
✓ Database created or already exists
✓ Created 15 tables
✓ All 15 tables created successfully
✓ Admin user already exists (or created)
```

#### 3.4 Set Permissions
```bash
# Set ownership
sudo chown -R www-data:www-data /var/www/image-gallery-cms

# Set directory permissions
sudo find /var/www/image-gallery-cms -type d -exec chmod 755 {} \;

# Set file permissions
sudo find /var/www/image-gallery-cms -type f -exec chmod 644 {} \;

# Set writable directories
sudo chmod -R 775 /var/www/image-gallery-cms/public/admin/uploads
sudo chmod -R 775 /var/www/image-gallery-cms/logs

# Verify .env is not web-accessible
sudo chmod 600 /var/www/image-gallery-cms/.env
```

### Phase 4: Post-Deployment

#### 4.1 Verify Installation
```bash
# Test database connection
php -r "new PDO('mysql:host=localhost;dbname=image_gallery_cms', 'user', 'pass');"

# Check file permissions
ls -la public/admin/uploads
ls -la logs

# Test web server
curl -I http://your-domain.com/
```

#### 4.2 Access and Test
1. Visit: `http://your-domain.com/`
2. Admin: `http://your-domain.com/admin/login.php`
3. Login: `admin` / `admin123`
4. **Change password immediately!**
5. Test image upload
6. Test image editing
7. Test page creation
8. Verify map functionality

#### 4.3 Enable HTTPS
```bash
# Install Certbot
sudo apt-get install certbot python3-certbot-apache

# Get certificate
sudo certbot --apache -d your-domain.com

# Auto-renewal
sudo certbot renew --dry-run
```

#### 4.4 Set Up Backups
```bash
# Create backup script
sudo nano /usr/local/bin/backup-gallery.sh
```

```bash
#!/bin/bash
BACKUP_DIR="/backups/gallery"
DATE=$(date +%Y%m%d)

# Backup database
mysqldump -u user -p'password' image_gallery_cms > "$BACKUP_DIR/db_$DATE.sql"

# Backup uploads
tar -czf "$BACKUP_DIR/uploads_$DATE.tar.gz" /var/www/image-gallery-cms/public/admin/uploads/

# Keep only last 7 days
find "$BACKUP_DIR" -name "*.sql" -mtime +7 -delete
find "$BACKUP_DIR" -name "*.tar.gz" -mtime +7 -delete
```

```bash
# Make executable
sudo chmod +x /usr/local/bin/backup-gallery.sh

# Add to cron (daily at 2 AM)
sudo crontab -e
0 2 * * * /usr/local/bin/backup-gallery.sh
```

## 🔒 Security Hardening

### Essential Security Steps

1. **Change Default Password**
   ```
   Login → Settings → Change Password
   ```

2. **Secure .env File**
   ```bash
   chmod 600 .env
   chown www-data:www-data .env
   ```

3. **Disable Directory Listing**
   ```apache
   # In .htaccess or Apache config
   Options -Indexes
   ```

4. **Enable HTTPS**
   ```bash
   # Force HTTPS redirect
   # Add to .htaccess:
   RewriteEngine On
   RewriteCond %{HTTPS} off
   RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```

5. **Configure Firewall**
   ```bash
   sudo ufw allow 80/tcp
   sudo ufw allow 443/tcp
   sudo ufw allow 22/tcp
   sudo ufw enable
   ```

6. **Disable PHP Errors in Production**
   ```ini
   # In php.ini
   display_errors = Off
   log_errors = On
   error_log = /var/log/php_errors.log
   ```

7. **Set Secure Session Settings**
   ```ini
   # In php.ini
   session.cookie_httponly = 1
   session.cookie_secure = 1
   session.use_strict_mode = 1
   ```

## 🔧 Troubleshooting

### Database Connection Failed
```bash
# Check MySQL is running
sudo systemctl status mysql

# Test connection
mysql -u username -p
USE image_gallery_cms;
SHOW TABLES;

# Check credentials
cat .env | grep DB_
```

### Permission Denied Errors
```bash
# Check ownership
ls -la /var/www/image-gallery-cms

# Fix ownership
sudo chown -R www-data:www-data /var/www/image-gallery-cms

# Fix permissions
sudo chmod -R 775 public/admin/uploads logs
```

### 500 Internal Server Error
```bash
# Check Apache error log
sudo tail -f /var/log/apache2/error.log

# Check PHP error log
sudo tail -f /var/log/php7.4-fpm.log

# Check application log
tail -f logs/error.log

# Enable error display temporarily
# In .env:
APP_DEBUG=true
```

### Upload Not Working
```bash
# Check PHP settings
php -i | grep -E 'upload_max_filesize|post_max_size|file_uploads'

# Increase limits in php.ini
upload_max_filesize = 50M
post_max_size = 50M
max_execution_time = 300

# Restart PHP-FPM
sudo systemctl restart php7.4-fpm

# Check directory permissions
ls -la public/admin/uploads
```

### Map Not Displaying
```bash
# Check if Leaflet files exist
ls -la public/js/leaflet/

# Check browser console for errors
# Verify GPS data exists
mysql -u user -p image_gallery_cms
SELECT COUNT(*) FROM exif_data WHERE gps_latitude IS NOT NULL;
```

## 📊 Monitoring and Maintenance

### Log Monitoring
```bash
# Application logs
tail -f logs/error.log

# Web server logs
sudo tail -f /var/log/apache2/access.log
sudo tail -f /var/log/apache2/error.log

# PHP logs
sudo tail -f /var/log/php7.4-fpm.log

# MySQL logs
sudo tail -f /var/log/mysql/error.log
```

### Performance Monitoring
```bash
# Check disk space
df -h

# Check memory usage
free -m

# Check MySQL performance
mysql -u root -p -e "SHOW PROCESSLIST;"

# Check Apache status
sudo systemctl status apache2
```

### Regular Maintenance Tasks

**Daily:**
- Check error logs
- Monitor disk space
- Verify backups completed

**Weekly:**
- Review security logs
- Check for failed login attempts
- Update content

**Monthly:**
- Update dependencies: `composer update`
- Test backup restoration
- Review and optimize database
- Check SSL certificate expiry

**Quarterly:**
- Security audit
- Performance optimization
- Update PHP/MySQL if needed
- Review and update documentation

## 📚 Additional Resources

### Documentation Files
- `deploy/README.md` - Full deployment guide
- `deploy/DEPLOYMENT_CHECKLIST.md` - Detailed checklist
- `deploy/REFACTORING_NOTES.md` - Code quality notes
- `DEPLOYMENT_SUMMARY.md` - Executive summary
- `QUICK_DEPLOY.txt` - Quick reference

### Support
- Check error logs first
- Review troubleshooting section
- Verify server requirements
- Test in staging environment

## ✅ Deployment Checklist

Use this quick checklist to ensure nothing is missed:

- [ ] Code tested locally
- [ ] Production .env configured
- [ ] Deployment script run successfully
- [ ] Files uploaded to server
- [ ] Database installed
- [ ] Permissions set correctly
- [ ] Web server configured
- [ ] Site accessible
- [ ] Admin password changed
- [ ] HTTPS enabled
- [ ] Backups configured
- [ ] Monitoring set up
- [ ] Documentation updated

## 🎉 Success!

Your Image Gallery CMS is now deployed and ready to use!

**Next Steps:**
1. Change the default admin password
2. Upload your first images
3. Create some pages
4. Share your gallery with the world!

**Need Help?**
- Review the documentation in `deploy/`
- Check the troubleshooting section
- Review server logs for errors

---

**Deployment Date:** _______________
**Deployed By:** _______________
**Server:** _______________
**Domain:** _______________
