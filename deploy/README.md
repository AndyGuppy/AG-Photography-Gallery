# Deployment Guide - Image Gallery CMS

This directory contains scripts and tools for deploying the Image Gallery CMS to a production server.

## Quick Start

### For Linux/Mac:
```bash
chmod +x deploy/deploy_to_server.sh
./deploy/deploy_to_server.sh
```

### For Windows:
```cmd
deploy\deploy_to_server.bat
```

## Deployment Scripts

### 1. `install_database.php`
Creates the database structure and default admin user.

**Usage:**
```bash
php deploy/install_database.php
```

**What it does:**
- Creates the database if it doesn't exist
- Creates all required tables (15 tables)
- Inserts default admin user (username: `admin`, password: `admin123`)
- Verifies database structure

**Requirements:**
- PHP 7.4+
- MySQL 8.0+ or MariaDB 10.5+
- Database credentials configured in `.env`

### 2. `cleanup_dev_files.php`
Removes development and test files before deployment.

**Usage:**
```bash
# Dry run (preview what will be deleted)
php deploy/cleanup_dev_files.php --dry-run

# Actually delete files
php deploy/cleanup_dev_files.php
```

**What it removes:**
- Test files (`test_*.php`, `*_test.php`)
- Debug files (`*_debug.php`, `check_*.php`)
- Development scripts (`fix_*.php`, `create_*.php`)
- Test directories (`tests/`, `.vscode/`)
- Development documentation
- Backup files

**What it keeps:**
- All source code (`src/`)
- Public files (`public/`)
- Configuration (`config/`)
- Essential documentation (`README.md`, `SETUP_INSTRUCTIONS.md`)
- Composer files

### 3. `deploy_to_server.sh` / `deploy_to_server.bat`
Complete deployment preparation script.

**Usage:**
```bash
# Linux/Mac
./deploy/deploy_to_server.sh

# Windows
deploy\deploy_to_server.bat

# Skip cleanup step
./deploy/deploy_to_server.sh --skip-cleanup
```

**What it does:**
1. Cleans up development files
2. Installs production Composer dependencies
3. Creates required directories
4. Sets file permissions (Linux/Mac only)
5. Checks/creates `.env` configuration
6. Creates deployment info document
7. Creates deployment archive (`.tar.gz` or `.zip`)

## Deployment Workflow

### Step 1: Prepare Locally

1. **Test your application:**
   ```bash
   # Ensure everything works locally
   php -S localhost:8000 -t public
   ```

2. **Update configuration:**
   ```bash
   # Copy and edit .env for production
   cp .env.example .env
   nano .env
   ```

3. **Run deployment script:**
   ```bash
   ./deploy/deploy_to_server.sh
   ```

### Step 2: Upload to Server

**Option A: Using SCP (Linux/Mac)**
```bash
scp ../image-gallery-cms-*.tar.gz user@server:/var/www/
ssh user@server
cd /var/www
tar -xzf image-gallery-cms-*.tar.gz
```

**Option B: Using FTP/SFTP**
- Use FileZilla, WinSCP, or similar
- Upload all files to your web directory
- Ensure `public/` is the document root

**Option C: Using Git**
```bash
# On server
git clone your-repo.git
cd your-repo
composer install --no-dev --optimize-autoloader
```

### Step 3: Configure Server

**Apache Configuration:**
```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/gallery/public
    
    <Directory /var/www/gallery/public>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/gallery-error.log
    CustomLog ${APACHE_LOG_DIR}/gallery-access.log combined
</VirtualHost>
```

**Nginx Configuration:**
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
    
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Step 4: Set Permissions

```bash
# Set ownership (replace www-data with your web server user)
sudo chown -R www-data:www-data /var/www/gallery

# Set directory permissions
sudo find /var/www/gallery -type d -exec chmod 755 {} \;

# Set file permissions
sudo find /var/www/gallery -type f -exec chmod 644 {} \;

# Set writable directories
sudo chmod -R 775 /var/www/gallery/public/admin/uploads
sudo chmod -R 775 /var/www/gallery/logs
```

### Step 5: Install Database

```bash
cd /var/www/gallery
php deploy/install_database.php
```

### Step 6: Verify Installation

1. **Check PHP extensions:**
   ```bash
   php -m | grep -E 'pdo|gd|exif|mbstring|fileinfo|curl'
   ```

2. **Test database connection:**
   ```bash
   php -r "new PDO('mysql:host=localhost;dbname=image_gallery_cms', 'user', 'pass');"
   ```

3. **Access the site:**
   - Public: `http://your-domain.com/`
   - Admin: `http://your-domain.com/admin/login.php`
   - Login: `admin` / `admin123`

4. **Change default password immediately!**

## Server Requirements

### Minimum Requirements
- **PHP:** 7.4 or higher
- **Database:** MySQL 8.0+ or MariaDB 10.5+
- **Web Server:** Apache 2.4+ or Nginx 1.18+
- **Disk Space:** 500MB minimum (more for media storage)
- **Memory:** 256MB PHP memory limit

### Required PHP Extensions
- PDO
- PDO_MySQL
- GD or ImageMagick
- EXIF
- mbstring
- fileinfo
- curl
- json
- session

### Optional Requirements
- **FFmpeg:** For video upload support
- **ImageMagick:** For better image processing (RAW support)
- **SSL Certificate:** For HTTPS (recommended)

## Security Checklist

- [ ] Change default admin password
- [ ] Configure `.env` with strong database password
- [ ] Ensure `.env` is not web-accessible
- [ ] Set proper file permissions (755 for directories, 644 for files)
- [ ] Enable HTTPS with SSL certificate
- [ ] Configure firewall rules
- [ ] Set up regular database backups
- [ ] Enable PHP error logging (disable display_errors)
- [ ] Keep PHP and dependencies updated
- [ ] Monitor logs for suspicious activity

## Troubleshooting

### Database Connection Failed
```bash
# Check MySQL is running
sudo systemctl status mysql

# Test connection
mysql -u username -p database_name

# Check .env credentials
cat .env | grep DB_
```

### Permission Denied Errors
```bash
# Fix ownership
sudo chown -R www-data:www-data /var/www/gallery

# Fix permissions
sudo chmod -R 775 public/admin/uploads
sudo chmod -R 775 logs
```

### 500 Internal Server Error
```bash
# Check Apache error log
sudo tail -f /var/log/apache2/error.log

# Check PHP error log
sudo tail -f /var/log/php7.4-fpm.log

# Enable error display temporarily
echo "display_errors = On" | sudo tee -a /etc/php/7.4/apache2/php.ini
sudo systemctl restart apache2
```

### Upload Not Working
```bash
# Check upload directory permissions
ls -la public/admin/uploads/

# Check PHP upload settings
php -i | grep -E 'upload_max_filesize|post_max_size|file_uploads'

# Increase limits in php.ini
upload_max_filesize = 50M
post_max_size = 50M
```

## Maintenance

### Backup Database
```bash
mysqldump -u username -p image_gallery_cms > backup_$(date +%Y%m%d).sql
```

### Backup Uploads
```bash
tar -czf uploads_backup_$(date +%Y%m%d).tar.gz public/admin/uploads/
```

### Update Application
```bash
cd /var/www/gallery
git pull origin main
composer install --no-dev --optimize-autoloader
# Run any database migrations if needed
```

### Monitor Logs
```bash
# Application logs
tail -f logs/error.log

# Web server logs
sudo tail -f /var/log/apache2/access.log
sudo tail -f /var/log/apache2/error.log
```

## Support

For issues or questions:
1. Check `DEPLOYMENT_INFO.txt` in the project root
2. Review `README.md` and `SETUP_INSTRUCTIONS.md`
3. Check server error logs
4. Verify all requirements are met

## License

See LICENSE file in project root.
