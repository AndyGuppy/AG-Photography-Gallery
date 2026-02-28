# AG Photography Gallery CMS - Requirements Document

## Project Overview

**Project Name:** AG Photography Gallery CMS  
**Version:** 1.0  
**Author:** Andy Guppy (The Disabled Developer)  
**Purpose:** A comprehensive wildlife photography content management system for displaying and managing UK wildlife photography with advanced features including EXIF data extraction, GPS mapping, image adjustments, and a professional dark-themed interface.

---

## 1. System Requirements

### 1.1 Server Requirements
- **Web Server:** Apache 2.4+ with mod_rewrite enabled
- **PHP:** Version 7.4 or higher
- **Database:** MySQL 5.7+ or MariaDB 10.3+
- **Storage:** Minimum 500MB for application, additional space for media files
- **Memory:** Minimum 256MB PHP memory limit (512MB recommended)

### 1.2 PHP Extensions Required
- PDO (PHP Data Objects)
- PDO MySQL Driver
- GD Library (image processing)
- EXIF extension (metadata extraction)
- Fileinfo extension
- JSON extension
- Session support
- cURL (for web enrichment features)

### 1.3 Optional Requirements
- FFmpeg (for video processing)
- ImageMagick (enhanced image processing)
- Composer (dependency management)

---

## 2. Functional Requirements

### 2.1 Public-Facing Features

#### 2.1.1 Home Page
- **FR-001:** Display hero section with site title and description
- **FR-002:** Show recent uploads (6 most recent images)
- **FR-003:** Display image thumbnails with names and upload dates
- **FR-004:** Provide "Browse Gallery" call-to-action button
- **FR-005:** Show total image count
- **FR-006:** Display professional footer with tech stack and author information
- **FR-007:** Include social media links (Facebook)

#### 2.1.2 Gallery Page
- **FR-008:** Display all images in responsive grid layout (4 columns desktop, 2 mobile)
- **FR-009:** Show image thumbnails with metadata
- **FR-010:** Implement search functionality by image name
- **FR-011:** Support pagination (12 images per page)
- **FR-012:** Display video thumbnails with play icon overlay
- **FR-013:** Show video duration on thumbnails
- **FR-014:** Provide filtering options
- **FR-015:** Link each thumbnail to detailed media view

#### 2.1.3 Media Detail Page
- **FR-016:** Display full-size image or video player
- **FR-017:** Show comprehensive metadata (camera, settings, location)
- **FR-018:** Display EXIF data (camera make/model, ISO, exposure, aperture, focal length)
- **FR-019:** Show enrichment data (description, location, historical info)
- **FR-020:** Display sharpness analysis and quality rating
- **FR-021:** Show date taken information
- **FR-022:** Respect user preferences for adjusted/sharpened versions
- **FR-023:** Provide "Back to Gallery" navigation

#### 2.1.4 Map View
- **FR-024:** Display interactive map using Leaflet.js
- **FR-025:** Show markers for all geotagged images
- **FR-026:** Cluster markers for better performance
- **FR-027:** Display image thumbnails in map popups
- **FR-028:** Link from map popup to media detail page
- **FR-029:** Filter to UK coordinates (49.9-60.9°N, 8.2°W-1.8°E)
- **FR-030:** Support map zoom and pan controls

### 2.2 Administrative Features

#### 2.2.1 Authentication & Security
- **FR-031:** Secure admin login with username/password
- **FR-032:** CSRF token protection on all forms
- **FR-033:** Rate limiting on login attempts (15-minute lockout)
- **FR-034:** Session management with secure cookies
- **FR-035:** Security headers (X-Frame-Options, CSP, etc.)
- **FR-036:** Password hashing using bcrypt
- **FR-037:** Automatic session timeout
- **FR-038:** Logout functionality

#### 2.2.2 Dashboard
- **FR-039:** Display statistics (total images, videos, geotagged media)
- **FR-040:** Show recent uploads with thumbnails (5 most recent)
- **FR-041:** Provide quick action buttons (Upload, Browse, View Site)
- **FR-042:** Display system status information

#### 2.2.3 Media Upload
- **FR-043:** Support drag-and-drop file upload
- **FR-044:** Accept multiple file formats (JPEG, PNG, GIF, WebP, RAW, MP4, MOV, AVI)
- **FR-045:** Validate file types and sizes
- **FR-046:** Generate unique filenames to prevent conflicts
- **FR-047:** Create thumbnails automatically
- **FR-048:** Extract EXIF data from images
- **FR-049:** Process GPS coordinates
- **FR-050:** Organize files by common name in folder structure
- **FR-051:** Sanitize filenames for web safety
- **FR-052:** Show upload progress
- **FR-053:** Display success/error messages
- **FR-054:** Support RAW image conversion to JPEG
- **FR-055:** Generate video thumbnails using FFmpeg

#### 2.2.4 Media Library Management
- **FR-056:** Display all media in grid view with thumbnails
- **FR-057:** Show media metadata (name, format, size, date)
- **FR-058:** Provide search functionality
- **FR-059:** Support filtering by media type
- **FR-060:** Implement pagination
- **FR-061:** Offer "Edit" action for each media item
- **FR-062:** Provide "Delete" functionality with confirmation
- **FR-063:** Support bulk selection and operations
- **FR-064:** Display media count

#### 2.2.5 Media Editing
- **FR-065:** Display media preview
- **FR-066:** Show all metadata (basic info, EXIF, enrichment, sharpness)
- **FR-067:** Provide "Adjust Image" link
- **FR-068:** Display file information (format, size, upload date)
- **FR-069:** Show camera information if available
- **FR-070:** Responsive layout with image panel and info sidebar

#### 2.2.6 Image Adjustment
- **FR-071:** Display side-by-side preview (original vs adjusted)
- **FR-072:** Provide contrast adjustment slider (-100 to +100)
- **FR-073:** Provide brightness adjustment slider (-100 to +100)
- **FR-074:** Provide saturation adjustment slider (-100 to +100)
- **FR-075:** Provide gamma adjustment slider (0.1 to 3.0)
- **FR-076:** Provide sharpness adjustment slider (0 to 100)
- **FR-077:** Real-time preview generation
- **FR-078:** Toggle between original and adjusted view
- **FR-079:** Save adjustments to database
- **FR-080:** Reset to automatic defaults option
- **FR-081:** Reset to original (no adjustments) option
- **FR-082:** Display current adjustment values

#### 2.2.7 Admin Map View
- **FR-083:** Display all geotagged media on interactive map
- **FR-084:** Show clustering for performance
- **FR-085:** Display thumbnails in popups
- **FR-086:** Link to edit page from map
- **FR-087:** Filter to UK coordinates

#### 2.2.8 Page Management
- **FR-088:** Create custom pages with WYSIWYG editor
- **FR-089:** Edit existing pages
- **FR-090:** Delete pages
- **FR-091:** Support rich text formatting
- **FR-092:** Manage page metadata (title, slug)
- **FR-093:** Preview pages before publishing

#### 2.2.9 Audit Logging
- **FR-094:** Log all administrative actions
- **FR-095:** Display audit trail with timestamps
- **FR-096:** Show user actions and IP addresses
- **FR-097:** Filter logs by date range
- **FR-098:** Search logs by action type
- **FR-099:** Paginate log entries

---

## 3. Non-Functional Requirements

### 3.1 Performance
- **NFR-001:** Page load time under 3 seconds on standard connection
- **NFR-002:** Thumbnail generation within 5 seconds
- **NFR-003:** Support concurrent uploads
- **NFR-004:** Efficient database queries with proper indexing
- **NFR-005:** Image caching for faster subsequent loads

### 3.2 Security
- **NFR-006:** All passwords must be hashed using bcrypt
- **NFR-007:** CSRF protection on all forms
- **NFR-008:** SQL injection prevention using prepared statements
- **NFR-009:** XSS protection through output escaping
- **NFR-010:** Secure session management
- **NFR-011:** Rate limiting on authentication
- **NFR-012:** Security headers implementation
- **NFR-013:** File upload validation and sanitization

### 3.3 Usability
- **NFR-014:** Responsive design for mobile, tablet, and desktop
- **NFR-015:** Intuitive navigation structure
- **NFR-016:** Consistent UI/UX across all pages
- **NFR-017:** Clear error messages and user feedback
- **NFR-018:** Accessible color contrast ratios
- **NFR-019:** Professional dark theme with mint green accents

### 3.4 Reliability
- **NFR-020:** Graceful error handling
- **NFR-021:** Database transaction support for data integrity
- **NFR-022:** Automatic backup recommendations
- **NFR-023:** Error logging for debugging
- **NFR-024:** Fallback mechanisms for missing dependencies

### 3.5 Maintainability
- **NFR-025:** Object-oriented PHP architecture
- **NFR-026:** Separation of concerns (MVC pattern)
- **NFR-027:** Comprehensive code documentation
- **NFR-028:** Consistent coding standards
- **NFR-029:** Modular component design
- **NFR-030:** Configuration management

### 3.6 Scalability
- **NFR-031:** Support for thousands of images
- **NFR-032:** Efficient file storage organization
- **NFR-033:** Database optimization for large datasets
- **NFR-034:** Pagination for large result sets

---

## 4. Database Requirements

### 4.1 Tables Required

#### 4.1.1 media
- Stores core media information
- Fields: id, common_name, original_format, file_path, thumbnail_path, file_size_bytes, upload_timestamp, media_type, duration_seconds, use_adjusted, adjusted_path, use_sharpened, sharpened_path

#### 4.1.2 exif_data
- Stores EXIF metadata from images
- Fields: media_id, camera_make, camera_model, lens_model, iso, exposure_time, f_number, focal_length, date_taken, gps_latitude, gps_longitude, gps_altitude, orientation, flash_used, white_balance, metering_mode, exposure_program

#### 4.1.3 enrichment_data
- Stores web-enriched information
- Fields: media_id, description, location, historical_info, species_info, enrichment_timestamp, enrichment_source

#### 4.1.4 sharpness_analysis
- Stores image quality metrics
- Fields: media_id, sharpness_score, quality_rating, analysis_timestamp, blur_detection, noise_level, contrast_score

#### 4.1.5 adjustment_data
- Stores user-defined image adjustments
- Fields: media_id, contrast_value, brightness_value, saturation_value, gamma_value, sharpness_value, adjustment_timestamp, is_automatic

#### 4.1.6 admin_users
- Stores administrator credentials
- Fields: id, username, password_hash, created_at, last_login

#### 4.1.7 sessions
- Manages user sessions
- Fields: session_id, user_id, ip_address, user_agent, created_at, last_activity, expires_at

#### 4.1.8 audit_log
- Tracks administrative actions
- Fields: id, user_id, action, entity_type, entity_id, details, ip_address, timestamp

#### 4.1.9 pages
- Stores custom CMS pages
- Fields: id, title, slug, content, created_at, updated_at

### 4.2 Indexes
- Primary keys on all id fields
- Foreign keys with proper constraints
- Indexes on frequently queried fields (media_type, upload_timestamp, gps coordinates)
- Unique constraints where appropriate

---

## 5. Design Requirements

### 5.1 Visual Design
- **DR-001:** Black background (#000000) for main pages
- **DR-002:** Dark card backgrounds (#1a1a2e, #16213e)
- **DR-003:** Mint green borders (#a8dadc) - 2px solid
- **DR-004:** Mint green accent color for text and highlights
- **DR-005:** Red accent for buttons (#e94560)
- **DR-006:** Elegant serif font for headers (Playfair Display/Georgia)
- **DR-007:** Sans-serif font for body text
- **DR-008:** Professional photography theme with camera lens graphics
- **DR-009:** Wildlife silhouettes in header
- **DR-010:** Smooth animations and transitions

### 5.2 Layout
- **DR-011:** Responsive grid layouts
- **DR-012:** Fixed header with navigation
- **DR-013:** Footer with tech stack and author info
- **DR-014:** Maximum content width of 1400px
- **DR-015:** Proper spacing and padding throughout
- **DR-016:** Card-based design for content sections

### 5.3 Navigation
- **DR-017:** Consistent header navigation across all pages
- **DR-018:** Active state indication for current page
- **DR-019:** Hover effects on interactive elements
- **DR-020:** Breadcrumb navigation where appropriate
- **DR-021:** "Back" links on detail pages

---

## 6. Technical Architecture

### 6.1 Directory Structure
```
AG_Photography/
├── config/
│   ├── autoload.php
│   ├── bootstrap.php
│   ├── database.php
│   └── schema.sql
├── src/
│   ├── Adjustment/
│   ├── Auth/
│   ├── Converter/
│   ├── Database/
│   ├── Enrichment/
│   ├── Exif/
│   ├── Sharpness/
│   ├── Storage/
│   └── Video/
├── public/
│   ├── admin/
│   ├── css/
│   ├── images/
│   ├── js/
│   └── *.php (public pages)
├── uploads/
│   └── media/
├── tests/
├── vendor/
└── docs/
```

### 6.2 Design Patterns
- **MVC Architecture:** Separation of concerns
- **Repository Pattern:** Database abstraction
- **Service Layer:** Business logic encapsulation
- **Dependency Injection:** Loose coupling
- **Factory Pattern:** Object creation
- **Singleton Pattern:** Database connections

### 6.3 Security Measures
- Prepared statements for all database queries
- CSRF token validation
- Password hashing with bcrypt
- Session security (httponly, secure flags)
- Input validation and sanitization
- Output escaping
- Rate limiting
- Security headers

---

## 7. Integration Requirements

### 7.1 Third-Party Libraries
- **Leaflet.js:** Interactive mapping (v1.9+)
- **Leaflet.markercluster:** Map marker clustering
- **TinyMCE/Quill:** WYSIWYG editor for pages
- **FFmpeg:** Video processing (optional)
- **ImageMagick:** Advanced image processing (optional)

### 7.2 APIs
- No external APIs required for core functionality
- Optional: Web enrichment services for metadata

---

## 8. Testing Requirements

### 8.1 Unit Testing
- Test all service classes
- Test database operations
- Test utility functions
- Test validation logic

### 8.2 Integration Testing
- Test upload workflow
- Test authentication flow
- Test image processing pipeline
- Test database transactions

### 8.3 Property-Based Testing
- EXIF extraction accuracy
- File storage organization
- Filename sanitization
- Metadata retrieval
- Referential integrity

### 8.4 Manual Testing
- Cross-browser compatibility (Chrome, Firefox, Safari, Edge)
- Responsive design on various devices
- Upload different file types
- Security testing (XSS, SQL injection attempts)
- Performance testing with large datasets

---

## 9. Deployment Requirements

### 9.1 Installation Steps
1. Extract files to web server directory
2. Configure database connection in config/database.php
3. Import schema.sql to create database structure
4. Set proper file permissions (uploads directory writable)
5. Configure Apache .htaccess for URL rewriting
6. Create admin user account
7. Test all functionality

### 9.2 Configuration
- Database credentials
- Upload directory paths
- Session configuration
- Security settings
- Optional: FFmpeg path
- Optional: ImageMagick path

### 9.3 Server Configuration
- Enable mod_rewrite
- Set PHP memory limit (512MB recommended)
- Configure upload_max_filesize (50MB+)
- Configure post_max_size (50MB+)
- Enable required PHP extensions
- Set proper timezone

---

## 10. Documentation Requirements

### 10.1 User Documentation
- Installation guide
- Admin user guide
- Upload instructions
- Image adjustment guide
- Troubleshooting guide

### 10.2 Developer Documentation
- Code architecture overview
- API documentation
- Database schema documentation
- Deployment guide
- Contributing guidelines

### 10.3 Inline Documentation
- PHPDoc comments on all classes and methods
- Inline comments for complex logic
- README files in major directories

---

## 11. Future Enhancements (Out of Scope for v1.0)

- Multi-user support with roles and permissions
- Image tagging and categorization
- Advanced search with filters
- Social media sharing integration
- Image watermarking
- Batch editing capabilities
- Export functionality (ZIP downloads)
- API for external integrations
- Mobile app
- Advanced analytics and reporting
- Image comparison tools
- Automated backup system
- CDN integration
- Multi-language support

---

## 12. Acceptance Criteria

The system will be considered complete when:

1. All functional requirements (FR-001 through FR-099) are implemented and tested
2. All non-functional requirements are met
3. Database schema is complete and optimized
4. Security measures are in place and tested
5. Design requirements are implemented consistently
6. Documentation is complete
7. System passes all testing phases
8. Deployment is successful on target server
9. Admin can successfully upload, manage, and display media
10. Public users can browse and view media without issues

---

## 13. Project Metadata

**Document Version:** 1.0  
**Last Updated:** February 20, 2026  
**Status:** Complete  
**Author:** Andy Guppy (The Disabled Developer)  
**Contact:** https://www.facebook.com/BigGuppy2/  
**LinkedIn:** https://www.linkedin.com/in/andyguppy/

---

## 14. Glossary

- **EXIF:** Exchangeable Image File Format - metadata embedded in image files
- **CSRF:** Cross-Site Request Forgery - a type of security vulnerability
- **CMS:** Content Management System
- **MVC:** Model-View-Controller architectural pattern
- **TDD:** Test-Driven Development
- **RAW:** Unprocessed image format from digital cameras
- **GPS:** Global Positioning System
- **UI/UX:** User Interface / User Experience
- **API:** Application Programming Interface
- **CDN:** Content Delivery Network

---

**End of Requirements Document**
