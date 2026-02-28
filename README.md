# AG Photography Gallery

A professional wildlife photography gallery CMS with automatic EXIF extraction, intelligent species information enrichment from web sources (BTO & Wikipedia), sharpness analysis, and GPS-based map visualization.

![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue)
![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-orange)
![License](https://img.shields.io/badge/License-Proprietary-red)

## ✨ Features

### Core Functionality
- 🔐 **Single Administrator Authentication** - Secure admin panel with session management
- 📸 **Multi-Format Image Upload** - JPEG, PNG, GIF, WebP, RAW (NEF, CR2, ARW)
- 🎥 **Video Support** - MP4, MOV, AVI, WebM with thumbnail generation
- 📊 **Automatic EXIF Extraction** - 15+ metadata fields including camera settings, GPS coordinates
- 🔍 **Intelligent Sharpness Analysis** - Automatic quality assessment and enhancement
- 🎨 **Image Quality Adjustment** - Automatic and manual controls for contrast, brightness, saturation
- 🌐 **Web-Based Species Enrichment** - Automatic fetching of species information from BTO and Wikipedia
- 🗺️ **GPS Map Visualization** - Interactive map with photo locations (UK-restricted)
- 🎯 **HD Image Storage** - Original quality preservation with optimized thumbnails
- 🌙 **Dark Theme UI** - Modern dark design with pastel accents
- 📄 **Multi-Page Website** - Static pages and blog foundation

### Species Information Enrichment
Automatically extracts and displays:
- **Latin Name** - Scientific nomenclature
- **UK Distribution** - Geographic presence across British Isles
- **Habitat** - Preferred environments and ecosystems
- **Similar Species** - Identification comparison
- **Breeding Season** - Nesting timing and reproduction periods
- **Sexual Differences** - Male, female, and juvenile characteristics
- **Description** - Comprehensive species overview

### EXIF Data Extraction
Captures 15+ technical fields:
- Camera Make & Model
- Software
- Exposure Time & F-Number
- ISO Speed
- Focal Length (actual & 35mm equivalent)
- Exposure Program & Mode
- White Balance
- Focus Mode
- Digital Zoom Ratio
- GPS Coordinates (Latitude, Longitude, Altitude)
- Date Taken

## 📋 Requirements

### Server Requirements
- **PHP**: 7.4 or higher
- **Database**: MySQL 8.0+ or MariaDB 10.5+
- **Web Server**: Apache with mod_rewrite enabled
- **Memory**: 256MB minimum (512MB recommended)
- **Disk Space**: Varies based on media library size

### PHP Extensions (Required)
- `pdo` - Database connectivity
- `pdo_mysql` - MySQL driver
- `gd` or `imagick` - Image processing
- `exif` - EXIF data extraction
- `curl` - Web enrichment API calls
- `mbstring` - String handling
- `json` - JSON data processing

### PHP Extensions (Optional)
- `imagick` - Advanced image processing and RAW format support
- `ffmpeg` - Video processing and thumbnail generation

### External Dependencies
- **ImageMagick** - For RAW image conversion (NEF, CR2, ARW)
- **FFmpeg** - For video processing (optional)
- **Composer** - For PHP dependency management

## 🚀 Quick Start

### 1. Clone Repository

```bash
git clone https://github.com/AndyGuppy/ag-photography-gallery.git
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

### 4. Run Installation Script

```bash
php install.php
```

The installation script will:
- ✓ Check system requirements
- ✓ Create database and tables
- ✓ Set up default admin user
- ✓ Configure file permissions
- ✓ Verify installation

### 5. Configure Web Server

#### Apache Configuration

Point your document root to the `public` directory:

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /path/to/ag-photography-gallery/public
    
    <Directory /path/to/ag-photography-gallery/public>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/ag-photography-error.log
    CustomLog ${APACHE_LOG_DIR}/ag-photography-access.log combined
</VirtualHost>
```

#### Nginx Configuration

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/ag-photography-gallery/public;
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

### 6. Access the Application

- **Public Gallery**: `http://your-domain.com/`
- **Admin Panel**: `http://your-domain.com/admin/login.php`

**Default Credentials:**
- Username: `admin`
- Password: `admin123`

⚠️ **IMPORTANT**: Change the default password immediately after first login!

## 📁 Project Structure

```
ag-photography-gallery/
├── config/                  # Configuration files
│   ├── autoload.php        # PSR-4 autoloader
│   ├── bootstrap.php       # Application initialization
│   ├── database.php        # Database configuration
│   └── schema.sql          # Database schema
├── database/               # Database migrations
│   ├── add_enhanced_exif_fields.sql
│   └── add_species_fields.sql
├── public/                 # Public web root
│   ├── admin/             # Admin panel
│   ├── css/               # Stylesheets
│   ├── js/                # JavaScript files
│   ├── images/            # Static images
│   ├── .htaccess          # Apache configuration
│   ├── index.php          # Homepage
│   ├── gallery.php        # Gallery view
│   ├── media.php          # Single media view
│   ├── map.php            # GPS map view
│   └── serve_image.php    # Image delivery
├── src/                    # PHP source code (PSR-4)
│   ├── Adjustment/        # Image adjustment services
│   ├── Auth/              # Authentication
│   ├── Converter/         # Format conversion (RAW)
│   ├── Database/          # Database repositories
│   ├── Enrichment/        # Web enrichment services
│   ├── Exif/              # EXIF extraction
│   ├── Logging/           # Audit logging
│   ├── Sharpness/         # Sharpness analysis
│   ├── Storage/           # File storage
│   ├── Upload/            # Upload handling
│   └── Video/             # Video processing
├── uploads/                # Uploaded media files
│   └── media/             # Organized by species name
├── logs/                   # Application logs
├── tests/                  # PHPUnit tests
├── vendor/                 # Composer dependencies
├── .env.example           # Environment template
├── .gitignore             # Git ignore rules
├── composer.json          # Composer configuration
├── install.php            # Installation script
└── README.md              # This file
```

## 🔧 Configuration

### Environment Variables

| Variable | Description | Default |
|----------|-------------|---------|
| `DB_HOST` | Database host | `localhost` |
| `DB_PORT` | Database port | `3306` |
| `DB_NAME` | Database name | `ag_photography` |
| `DB_USER` | Database username | `root` |
| `DB_PASS` | Database password | - |

### File Permissions

Ensure these directories are writable by the web server:

```bash
chmod -R 755 uploads/
chmod -R 755 logs/
chown -R www-data:www-data uploads/
chown -R www-data:www-data logs/
```

## 📖 Usage

### Uploading Images

1. Login to admin panel
2. Navigate to "Upload Media"
3. Select image files (JPEG, PNG, RAW, etc.)
4. Enter common name (e.g., "Dipper", "Tufted Duck")
5. Upload - EXIF data and species information will be automatically extracted

### Species Information

Species information is automatically fetched from:
1. **BTO (British Trust for Ornithology)** - Primary source for UK birds
2. **Wikipedia** - Fallback source with alternative name matching

The system caches enrichment data for 30 days to minimize API calls.

### Manual Cache Clearing

To re-fetch species information:

```bash
php clear_enrichment_cache.php
```

### Image Adjustments

The system automatically analyzes and adjusts images for optimal quality. Manual adjustments are available in the admin panel:
- Contrast
- Brightness
- Saturation
- Gamma
- Sharpness

## 🗺️ GPS Map Feature

The interactive map displays photo locations using GPS coordinates from EXIF data. The map is restricted to UK coordinates for privacy and relevance.

**Requirements:**
- Images must have GPS EXIF data
- Coordinates must be within UK bounds

## 🔒 Security

### Best Practices

1. **Change Default Password** - Immediately after installation
2. **Use HTTPS** - Configure SSL/TLS certificates
3. **File Permissions** - Restrict write access to necessary directories only
4. **Database Security** - Use strong passwords and restrict access
5. **Regular Updates** - Keep PHP and dependencies up to date
6. **Backup Strategy** - Regular database and file backups

### Security Features

- Password hashing with bcrypt (cost factor 12)
- Prepared statements for SQL injection prevention
- Session security (httponly, samesite)
- CSRF protection ready
- Input validation and sanitization
- Secure file upload validation

## 🧪 Testing

Run the test suite:

```bash
composer test
```

Property-based tests using Eris:

```bash
php tests/run_all_property_tests.php
```

## 🐛 Troubleshooting

### Common Issues

**Database Connection Failed**
- Verify database credentials in `.env`
- Ensure MySQL service is running
- Check firewall settings

**Images Not Uploading**
- Check `uploads/` directory permissions
- Verify PHP `upload_max_filesize` and `post_max_size` settings
- Ensure sufficient disk space

**EXIF Data Not Extracting**
- Verify PHP `exif` extension is loaded
- Check that images contain EXIF data
- For RAW files, ensure ImageMagick is installed

**Species Information Not Loading**
- Check internet connectivity
- Verify `curl` extension is loaded
- Clear enrichment cache: `php clear_enrichment_cache.php`

**RAW Images Not Converting**
- Install ImageMagick with RAW delegates
- Verify ImageMagick installation: `convert -version`

## 📝 Development

### Autoloading

The project uses PSR-4 autoloading. Classes in `src/` are automatically loaded with the namespace `ImageGalleryCMS\`.

Example:
```php
// File: src/Enrichment/WebEnrichmentService.php
namespace ImageGalleryCMS\Enrichment;

class WebEnrichmentService {
    // ...
}

// Usage:
use ImageGalleryCMS\Enrichment\WebEnrichmentService;
$service = new WebEnrichmentService($db);
```

### Database Access

```php
require_once __DIR__ . '/config/bootstrap.php';
use ImageGalleryCMS\Database\Connection;

$db = Connection::getInstance();
```

### Adding New Features

1. Create classes in appropriate `src/` subdirectory
2. Follow PSR-4 naming conventions
3. Use prepared statements for database queries
4. Add tests in `tests/` directory
5. Update documentation

## 🤝 Contributing

This is a proprietary project. For contributions or feature requests, please contact the project maintainer.

## 📄 License

Proprietary - All rights reserved

Developed by **Andy Guppy** (The Disabled Developer)

## 🙏 Acknowledgments

- **BTO (British Trust for Ornithology)** - UK bird species data
- **Wikipedia** - General species information
- **Leaflet.js** - Interactive mapping
- **TinyMCE** - WYSIWYG editor

## 📞 Support

For issues, questions, or feature requests:
- GitHub Issues: https://github.com/AndyGuppy/ag-photography-gallery/issues
- Facebook: [BigGuppy2](https://www.facebook.com/BigGuppy2/)

## 🔄 Version History

### v1.0.0 (Current)
- Initial release
- Core gallery functionality
- EXIF extraction (15+ fields)
- Species information enrichment
- Sharpness analysis
- GPS map visualization
- Dark theme UI
- Admin panel
- Multi-format support (JPEG, PNG, RAW, Video)

---

**Built with ❤️ for wildlife photography enthusiasts**
