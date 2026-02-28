# Quick Start Guide

Get AG Photography Gallery up and running in 5 minutes!

## Prerequisites

Before you begin, ensure you have:
- ✅ PHP 7.4 or higher
- ✅ MySQL 8.0+ or MariaDB 10.5+
- ✅ Apache with mod_rewrite
- ✅ Composer installed
- ✅ Git installed

## Installation Steps

### 1. Clone the Repository

```bash
git clone https://github.com/yourusername/ag-photography-gallery.git
cd ag-photography-gallery
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment

```bash
cp .env.example .env
```

Edit `.env` with your database credentials:

```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=ag_photography
DB_USER=your_username
DB_PASS=your_password
```

### 4. Run Installation

```bash
php install.php
```

The installer will:
- ✓ Check system requirements
- ✓ Create database and tables
- ✓ Set up admin user
- ✓ Configure permissions

### 5. Configure Web Server

#### Option A: PHP Built-in Server (Development)

```bash
php -S localhost:8000 -t public
```

Visit: `http://localhost:8000`

#### Option B: Apache (Production)

Create virtual host pointing to `public` directory:

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /path/to/ag-photography-gallery/public
    
    <Directory /path/to/ag-photography-gallery/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Restart Apache:
```bash
sudo systemctl restart apache2
```

### 6. Login to Admin Panel

Visit: `http://your-domain.com/admin/login.php`

**Default Credentials:**
- Username: `admin`
- Password: `admin123`

⚠️ **Change this password immediately!**

## First Steps After Installation

### 1. Change Admin Password

1. Login to admin panel
2. Go to Settings
3. Change password
4. Logout and login with new password

### 2. Upload Your First Image

1. Click "Upload Media"
2. Select an image file
3. Enter common name (e.g., "Robin", "Dipper")
4. Click Upload
5. EXIF data and species info will be automatically extracted!

### 3. View Your Gallery

Visit the homepage to see your uploaded images in the gallery.

### 4. Check the Map

If your images have GPS data, visit the Map page to see photo locations.

## Common Issues

### Database Connection Failed

**Problem:** Can't connect to database

**Solution:**
1. Check MySQL is running: `sudo systemctl status mysql`
2. Verify credentials in `.env`
3. Ensure database user has proper permissions

### Images Not Uploading

**Problem:** Upload fails or shows error

**Solution:**
1. Check permissions: `chmod -R 755 uploads/`
2. Verify PHP settings:
   ```ini
   upload_max_filesize = 50M
   post_max_size = 50M
   ```
3. Check disk space

### EXIF Data Not Showing

**Problem:** EXIF fields are empty

**Solution:**
1. Verify PHP exif extension: `php -m | grep exif`
2. Check image has EXIF data
3. For RAW files, install ImageMagick

### Species Info Not Loading

**Problem:** Species information is blank

**Solution:**
1. Check internet connection
2. Verify curl extension: `php -m | grep curl`
3. Clear cache: `php clear_enrichment_cache.php`

## Next Steps

### Customize Your Gallery

1. **Update Site Name**
   - Edit `public/index.php`
   - Change header title and branding

2. **Add Custom Pages**
   - Use admin panel to create static pages
   - Add About, Contact, etc.

3. **Configure Theme**
   - Edit `public/css/dark-theme.css`
   - Customize colors and styling

### Advanced Features

1. **RAW Image Support**
   ```bash
   # Install ImageMagick
   sudo apt-get install imagemagick
   
   # Verify installation
   convert -version
   ```

2. **Video Support**
   ```bash
   # Install FFmpeg
   sudo apt-get install ffmpeg
   
   # Verify installation
   ffmpeg -version
   ```

3. **Enable HTTPS**
   ```bash
   # Install Certbot
   sudo apt-get install certbot python3-certbot-apache
   
   # Get certificate
   sudo certbot --apache -d your-domain.com
   ```

## Development Mode

### Enable Debug Mode

Edit `config/bootstrap.php`:

```php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Run Tests

```bash
# Unit tests
composer test

# Property-based tests
php tests/run_all_property_tests.php
```

### Watch Logs

```bash
tail -f logs/application.log
```

## Production Checklist

Before deploying to production:

- [ ] Change default admin password
- [ ] Configure HTTPS/SSL
- [ ] Set proper file permissions
- [ ] Disable error display
- [ ] Configure backups
- [ ] Review security settings
- [ ] Test all functionality
- [ ] Set up monitoring

## Getting Help

- 📖 Read the full [README.md](README.md)
- 🐛 Report issues on GitHub
- 💬 Contact: [Facebook](https://www.facebook.com/BigGuppy2/)

## Useful Commands

```bash
# Clear enrichment cache
php clear_enrichment_cache.php

# Check database tables
mysql -u root -p ag_photography -e "SHOW TABLES;"

# View recent uploads
mysql -u root -p ag_photography -e "SELECT common_name, upload_timestamp FROM media ORDER BY upload_timestamp DESC LIMIT 10;"

# Check PHP version and extensions
php -v
php -m

# Test database connection
php -r "new PDO('mysql:host=localhost;dbname=ag_photography', 'user', 'pass');"
```

## Resources

- [Full Documentation](README.md)
- [Contributing Guide](CONTRIBUTING.md)
- [Changelog](CHANGELOG.md)
- [License](LICENSE)

---

**Happy photographing! 📸**

Built with ❤️ by Andy Guppy (The Disabled Developer)
