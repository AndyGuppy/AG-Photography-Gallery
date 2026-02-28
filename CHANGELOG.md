# Changelog

All notable changes to AG Photography Gallery will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2024-02-28

### Added
- Initial release of AG Photography Gallery
- Single administrator authentication system
- Multi-format image upload support (JPEG, PNG, GIF, WebP, RAW formats)
- Video upload support (MP4, MOV, AVI, WebM)
- Automatic EXIF data extraction (15+ fields)
  - Camera make and model
  - Software
  - Exposure settings (time, f-number, program, mode)
  - ISO speed
  - Focal length (actual and 35mm equivalent)
  - Digital zoom ratio
  - White balance and focus mode
  - GPS coordinates (latitude, longitude, altitude)
  - Date taken
- Intelligent sharpness analysis and enhancement
- Automatic image quality adjustment
- Manual adjustment controls (contrast, brightness, saturation, gamma, sharpness)
- Web-based species information enrichment
  - BTO (British Trust for Ornithology) integration as primary source
  - Wikipedia integration as fallback source
  - Automatic extraction of:
    - Latin name (scientific nomenclature)
    - UK distribution
    - Habitat information
    - Similar species
    - Breeding season
    - Sexual differences (male/female/juvenile characteristics)
    - Species description
- 30-day caching system for enrichment data
- GPS map visualization with Leaflet.js (UK-restricted)
- HD image storage with thumbnail generation
- Dark theme UI with pastel color accents
- Multi-page website structure
- Blog foundation (posts, categories, tags)
- Audit trail for metadata changes
- Session management with security features
- PSR-4 autoloading
- Comprehensive database schema
- Installation script with system checks
- Property-based testing with Eris
- Unit testing with PHPUnit

### Security
- Password hashing with bcrypt (cost factor 12)
- Prepared statements for SQL injection prevention
- Session security (httponly, samesite)
- Input validation and sanitization
- Secure file upload validation
- CSRF protection ready

### Documentation
- Comprehensive README with installation instructions
- Contributing guidelines
- Code documentation with DocBlocks
- Database schema documentation
- Deployment guides
- Troubleshooting guides

## [Unreleased]

### Planned Features
- Multi-user support with role-based access control
- Image tagging and categorization
- Advanced search and filtering
- Batch upload functionality
- Image editing tools (crop, rotate, filters)
- Social media integration
- RSS feed for blog
- Email notifications
- API for external integrations
- Mobile app companion
- Advanced analytics and statistics
- Watermarking options
- Print ordering system
- Client galleries with password protection

### Known Issues
- RAW file conversion requires ImageMagick with proper delegates
- Video processing requires FFmpeg installation
- Map feature limited to UK coordinates
- Species enrichment limited to BTO and Wikipedia sources

---

## Version History

### Version Numbering

- **Major version** (X.0.0): Breaking changes, major new features
- **Minor version** (0.X.0): New features, backwards compatible
- **Patch version** (0.0.X): Bug fixes, minor improvements

### Release Notes Format

Each release includes:
- **Added**: New features
- **Changed**: Changes to existing functionality
- **Deprecated**: Features to be removed in future versions
- **Removed**: Removed features
- **Fixed**: Bug fixes
- **Security**: Security improvements

---

## Support

For questions about changes or to report issues:
- Create an issue on GitHub
- Contact: [Facebook](https://www.facebook.com/BigGuppy2/)

## Contributors

- **Andy Guppy** (The Disabled Developer) - Initial development and maintenance

---

**Note**: This changelog is maintained manually. Please update it with each significant change to the project.
