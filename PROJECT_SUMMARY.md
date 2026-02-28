# AG Photography Gallery - Project Summary

## Overview

AG Photography Gallery is a professional wildlife photography content management system designed specifically for nature photographers. The system automatically extracts technical metadata (EXIF), enriches images with species information from authoritative web sources, and presents everything in a beautiful dark-themed interface.

## Key Features

### 1. Intelligent Media Management
- **Multi-format Support**: JPEG, PNG, GIF, WebP, RAW (NEF, CR2, ARW), and video formats
- **Automatic Processing**: Thumbnail generation, format conversion, quality optimization
- **Organized Storage**: Files organized by species name for easy management
- **Version Control**: Original, sharpened, and adjusted versions tracked separately

### 2. EXIF Data Extraction (15+ Fields)
The system automatically extracts comprehensive technical metadata:
- Camera information (make, model, software)
- Exposure settings (time, f-number, program, mode)
- ISO speed and focal length (actual and 35mm equivalent)
- Advanced settings (digital zoom, white balance, focus mode)
- GPS coordinates (latitude, longitude, altitude)
- Date and time taken

### 3. Species Information Enrichment
Automatically fetches and displays species data from:
- **BTO (British Trust for Ornithology)** - Primary source for UK birds
- **Wikipedia** - Fallback source with alternative name matching

Extracted information includes:
- Latin name (scientific nomenclature)
- UK distribution patterns
- Habitat preferences
- Similar species for identification
- Breeding season timing
- Sexual differences (male/female/juvenile characteristics)
- Comprehensive species description

### 4. Image Quality Analysis
- **Sharpness Detection**: Automatic analysis of image sharpness
- **Quality Rating**: Sharp, moderate, or blurry classification
- **Auto-Enhancement**: Intelligent sharpening when needed
- **Manual Adjustments**: Fine-tune contrast, brightness, saturation, gamma, sharpness

### 5. GPS Map Visualization
- Interactive map using Leaflet.js
- Photo locations plotted from GPS EXIF data
- UK-restricted for privacy and relevance
- Click markers to view photos

### 6. Modern UI/UX
- Dark theme with pastel accents
- Responsive design (mobile, tablet, desktop)
- Fast loading with optimized images
- Intuitive navigation
- Accessibility considerations

## Technical Architecture

### Backend (PHP)
```
src/
├── Adjustment/          # Image quality adjustment
├── Auth/                # Authentication and sessions
├── Converter/           # Format conversion (RAW to JPEG)
├── Database/            # Repository pattern for data access
├── Enrichment/          # Web API integration for species data
├── Exif/                # EXIF extraction and parsing
├── Logging/             # Audit trail and logging
├── Sharpness/           # Image sharpness analysis
├── Storage/             # File system operations
├── Upload/              # Upload handling and validation
└── Video/               # Video processing
```

### Database (MySQL)
- **media**: Core media items (images/videos)
- **exif_data**: Technical metadata
- **enrichment_data**: Species information
- **sharpness_analysis**: Quality metrics
- **adjustment_data**: Image adjustments
- **enrichment_cache**: API response caching (30 days)
- **audit_log**: Change tracking
- **admin_user**: Authentication
- **sessions**: Session management
- **pages**: Static content
- **blog_posts**: Blog system foundation

### Frontend
- Vanilla JavaScript (no framework dependencies)
- CSS3 with custom properties for theming
- Leaflet.js for mapping
- TinyMCE for WYSIWYG editing
- Responsive grid layouts

## Data Flow

### Image Upload Flow
```
1. User uploads image → Upload validation
2. File saved to uploads/media/{common_name}/
3. Thumbnail generated
4. EXIF data extracted → exif_data table
5. Sharpness analyzed → sharpness_analysis table
6. Species info fetched → enrichment_data table
7. Cache stored → enrichment_cache table
8. Audit log created → audit_log table
```

### Species Enrichment Flow
```
1. Check cache (enrichment_cache)
   ├─ If cached and not expired → Return cached data
   └─ If not cached or expired:
      2. Query BTO API
         ├─ If successful → Extract data, cache, return
         └─ If failed:
            3. Query Wikipedia API
               ├─ Try exact name
               ├─ Try alternative names
               └─ Extract data, cache, return
```

## Security Features

### Authentication
- Bcrypt password hashing (cost factor 12)
- Secure session management
- Session timeout and regeneration
- IP address and user agent tracking

### Data Protection
- Prepared statements (SQL injection prevention)
- Input validation and sanitization
- File upload validation (type, size, content)
- CSRF protection ready
- XSS prevention through output escaping

### File Security
- Uploads directory protected (.htaccess)
- Serve images through PHP script (access control)
- File type verification (not just extension)
- Size limits enforced

## Performance Optimizations

### Caching Strategy
- **Enrichment Cache**: 30-day TTL for species data
- **Image Thumbnails**: Generated once, served repeatedly
- **Database Indexes**: Optimized for common queries

### Image Optimization
- Thumbnail generation (max 300x300px)
- Quality-based compression
- Progressive JPEG encoding
- Lazy loading ready

### Database Optimization
- Indexed columns for fast lookups
- Foreign key constraints for data integrity
- JSON columns for flexible data storage
- Efficient query patterns

## Deployment Options

### Development
```bash
php -S localhost:8000 -t public
```

### Production (Apache)
```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /path/to/public
    <Directory /path/to/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### Production (Nginx)
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/public;
    index index.php;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        include fastcgi_params;
    }
}
```

### Docker Support
Docker configuration available in `dev-sandbox/` for multi-service development environment.

## Testing Strategy

### Unit Tests (PHPUnit)
- Service layer testing
- Repository pattern testing
- Utility function testing

### Property-Based Tests (Eris)
- EXIF extraction validation
- Enrichment data validation
- Upload handling validation
- Storage operations validation

### Manual Testing
- Upload various image formats
- Test species enrichment
- Verify EXIF extraction
- Check map functionality
- Test admin operations

## API Integrations

### BTO (British Trust for Ornithology)
- **URL Pattern**: `https://www.bto.org/learn/about-birds/birdfacts/{bird-name}`
- **Method**: HTTP GET with HTML parsing
- **Rate Limiting**: Cached for 30 days
- **Fallback**: Wikipedia if BTO fails

### Wikipedia API
- **Endpoint**: `https://en.wikipedia.org/w/api.php`
- **Method**: HTTP GET with JSON response
- **Parameters**: action=query, prop=extracts, format=json
- **Rate Limiting**: Cached for 30 days

## File Structure

```
ag-photography-gallery/
├── config/              # Configuration and bootstrap
├── database/            # Schema and migrations
├── public/              # Web root (document root)
│   ├── admin/          # Admin panel
│   ├── css/            # Stylesheets
│   ├── js/             # JavaScript
│   └── images/         # Static assets
├── src/                 # PHP source (PSR-4)
├── uploads/             # User uploads (not in git)
├── logs/                # Application logs (not in git)
├── tests/               # Test suite
├── vendor/              # Composer dependencies (not in git)
├── .env.example         # Environment template
├── .gitignore           # Git ignore rules
├── composer.json        # PHP dependencies
├── install.php          # Installation script
├── README.md            # Main documentation
├── QUICK_START.md       # Quick start guide
├── CONTRIBUTING.md      # Contribution guidelines
├── CHANGELOG.md         # Version history
└── LICENSE              # License file
```

## Future Enhancements

### Planned Features
- Multi-user support with roles
- Advanced search and filtering
- Batch upload functionality
- Image editing tools (crop, rotate)
- Social media integration
- RSS feed for blog
- Email notifications
- RESTful API
- Mobile app
- Print ordering system

### Technical Improvements
- Redis caching layer
- CDN integration
- Image lazy loading
- Progressive web app (PWA)
- GraphQL API
- Elasticsearch integration
- Automated testing CI/CD
- Docker production images

## Browser Support

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+
- Mobile browsers (iOS Safari, Chrome Mobile)

## System Requirements

### Minimum
- PHP 7.4
- MySQL 8.0
- 256MB RAM
- 1GB disk space
- Apache 2.4

### Recommended
- PHP 8.1+
- MySQL 8.0+
- 512MB RAM
- 10GB+ disk space
- Apache 2.4+ or Nginx 1.18+
- ImageMagick for RAW support
- FFmpeg for video support

## License

Proprietary - All rights reserved
Copyright (c) 2024 Andy Guppy (The Disabled Developer)

## Credits

**Developer**: Andy Guppy (The Disabled Developer)
**Contact**: [Facebook](https://www.facebook.com/BigGuppy2/)

**Data Sources**:
- BTO (British Trust for Ornithology)
- Wikipedia

**Technologies**:
- PHP, MySQL, JavaScript, HTML5, CSS3
- Leaflet.js, TinyMCE
- Composer, PHPUnit, Eris

---

**Built with ❤️ for wildlife photography enthusiasts**
