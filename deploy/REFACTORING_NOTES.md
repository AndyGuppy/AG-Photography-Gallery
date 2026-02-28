# Code Refactoring Notes

Based on the duplication analysis, here are the identified issues and recommendations.

## Duplicate Functions to Address

### 1. Utility Functions (HIGH PRIORITY)

#### `generateUuid()` - Duplicate in 2 files
- **Location 1:** `src/Storage/ImageStorage.php`
- **Location 2:** `src/Upload/UploadHandler.php`
- **Recommendation:** Create a `src/Utilities/UuidGenerator.php` class
- **Action:** Consolidate into a single utility class

#### `isImageMagickAvailable()` - Duplicate in 3 files
- **Location 1:** `src/Adjustment/ImageAdjuster.php`
- **Location 2:** `src/Sharpness/ImageEnhancer.php`
- **Location 3:** `src/Sharpness/SharpnessAnalyzer.php`
- **Recommendation:** Create a `src/Utilities/ImageProcessingHelper.php` class
- **Action:** Consolidate into a single utility class

#### `loadImageWithGD()` - Duplicate in 2 files
- **Location 1:** `src/Sharpness/ImageEnhancer.php`
- **Location 2:** `src/Sharpness/SharpnessAnalyzer.php`
- **Recommendation:** Move to `src/Utilities/ImageProcessingHelper.php`
- **Action:** Consolidate into utility class

#### `generateThumbnail()` - Duplicate in 2 files
- **Location 1:** `src/Storage/ImageStorage.php`
- **Location 2:** `src/Video/VideoProcessor.php`
- **Recommendation:** These are actually different implementations (image vs video)
- **Action:** Keep separate but rename for clarity:
  - `generateImageThumbnail()` in ImageStorage
  - `generateVideoThumbnail()` in VideoProcessor

### 2. Authentication Functions (MEDIUM PRIORITY)

#### `requireAuth()` - Duplicate in 2 files
- **Location 1:** `src/Auth/admin_auth.php`
- **Location 2:** `src/Auth/SessionMiddleware.php`
- **Recommendation:** Use SessionMiddleware exclusively
- **Action:** Remove `admin_auth.php` and update all references

#### `isAuthenticated()` - Duplicate in 2 files
- **Location 1:** `src/Auth/AuthenticationSystem.php`
- **Location 2:** `src/Auth/SessionMiddleware.php`
- **Recommendation:** SessionMiddleware should call AuthenticationSystem
- **Action:** Remove duplicate from SessionMiddleware

### 3. Page Editor Functions (LOW PRIORITY - Development Files)

#### Media Picker Functions - Duplicate in 3 files
- `loadMediaLibrary()`
- `openMediaPicker()`
- `closeMediaPicker()`
- `selectMedia()`

**Files:**
- `public/admin/page_edit.php` (KEEP - main file)
- `public/admin/page_edit_quill.php` (REMOVE - backup)
- `public/admin/page_edit_tinymce_backup.php` (REMOVE - backup)

**Action:** Delete backup files during cleanup

### 4. Database Functions (REVIEW NEEDED)

#### `deleteMedia()` - Duplicate in 3 files
- **Location 1:** `src/Database/MetadataDatabase.php` - Deletes DB record
- **Location 2:** `src/Storage/ImageStorage.php` - Deletes physical files
- **Location 3:** `public/admin/media.php` - Handles HTTP request

**Recommendation:** These serve different purposes in different layers
**Action:** Keep all but consider renaming for clarity:
- `deleteMediaRecord()` in MetadataDatabase
- `deleteMediaFiles()` in ImageStorage
- `handleDeleteRequest()` in media.php

## Large Files to Refactor

### Files Over 400 Lines

1. **src/Database/MetadataDatabase.php** (501 lines)
   - **Issue:** Too many responsibilities
   - **Recommendation:** Split into:
     - `MediaRepository.php` - Media CRUD
     - `ExifRepository.php` - EXIF operations
     - `EnrichmentRepository.php` - Enrichment operations
     - `AuditRepository.php` - Audit logging

2. **public/admin/adjust_image.php** (460 lines)
   - **Issue:** Mixed concerns (UI + logic)
   - **Recommendation:** Extract JavaScript to separate file
   - **Action:** Create `public/js/admin/image-adjuster.js`

3. **public/admin/page_edit.php** (440 lines)
   - **Issue:** Mixed concerns (UI + logic)
   - **Recommendation:** Extract JavaScript to separate file
   - **Action:** Create `public/js/admin/page-editor.js`

## Pattern-Based Refactoring

### Session Management
**Issue:** `session_start()` called in multiple files
**Files Affected:** 3 files
**Recommendation:** Centralize in bootstrap or middleware
**Action:** Create `config/bootstrap.php` to handle session initialization

### Error Logging
**Issue:** Direct `error_log()` calls in 22 files
**Current:** Already using `ErrorLogger` class in most places
**Action:** Ensure all files use `ErrorLogger::log()` instead of direct `error_log()`

### File Existence Checks
**Issue:** Repeated `file_exists()` calls in 21 files
**Recommendation:** Create `FileSystemHelper` utility class
**Action:** Low priority - this is a common PHP pattern

## Proposed Utility Classes

### 1. `src/Utilities/UuidGenerator.php`
```php
<?php
namespace ImageGalleryCMS\Utilities;

class UuidGenerator {
    public static function generate(): string {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
```

### 2. `src/Utilities/ImageProcessingHelper.php`
```php
<?php
namespace ImageGalleryCMS\Utilities;

class ImageProcessingHelper {
    public static function isImageMagickAvailable(): bool {
        $output = [];
        $returnVar = 0;
        exec('convert -version 2>&1', $output, $returnVar);
        return $returnVar === 0;
    }
    
    public static function loadImageWithGD(string $imagePath) {
        $imageInfo = getimagesize($imagePath);
        if ($imageInfo === false) {
            return false;
        }
        
        switch ($imageInfo[2]) {
            case IMAGETYPE_JPEG:
                return imagecreatefromjpeg($imagePath);
            case IMAGETYPE_PNG:
                return imagecreatefrompng($imagePath);
            case IMAGETYPE_GIF:
                return imagecreatefromgif($imagePath);
            default:
                return false;
        }
    }
}
```

## Implementation Priority

### Phase 1: Critical Duplicates (Do Before Deployment)
1. ✅ Remove backup page editor files (page_edit_quill.php, page_edit_tinymce_backup.php)
2. ✅ Remove admin_auth.php (use SessionMiddleware)
3. ✅ Create UuidGenerator utility
4. ✅ Create ImageProcessingHelper utility
5. ✅ Update all references to use new utilities

### Phase 2: Code Organization (Post-Deployment)
1. Split MetadataDatabase into repositories
2. Extract JavaScript from large PHP files
3. Centralize session management
4. Standardize error logging

### Phase 3: Optimization (Future)
1. Implement caching layer
2. Optimize database queries
3. Add database indexes
4. Implement lazy loading for images

## Files to Delete (Already in cleanup script)

### Test Files
- All files matching `test_*.php`
- All files matching `*_test.php`
- All files matching `*_debug.php`
- All files matching `check_*.php`

### Development Scripts
- `fix_*.php`
- `create_*.php`
- `rebuild_*.php`
- `reset_*.php`
- `update_*.php`

### Backup Files
- `public/admin/page_edit_quill.php`
- `public/admin/page_edit_tinymce_backup.php`

### Development Docs
- `docs/` directory (all files)

## Notes

- Most `__construct` duplicates are normal (each class has its own constructor)
- Some "duplicates" serve different purposes in different layers (e.g., deleteMedia)
- Focus on utility function consolidation first
- Large file refactoring can be done post-deployment
- Always test after refactoring!

## Testing After Refactoring

After implementing any refactoring:
1. Run all property-based tests
2. Test critical workflows manually
3. Check error logs for issues
4. Verify no broken references
5. Test on staging environment before production
