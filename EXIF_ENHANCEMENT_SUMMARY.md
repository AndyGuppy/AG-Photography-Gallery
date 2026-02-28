# EXIF and Species Information Enhancement

## Overview
Enhanced the media detail page to display comprehensive EXIF information and detailed species data.

## Changes Made

### 1. Database Schema Updates

**New EXIF Fields Added:**
- `software` - Camera firmware version
- `exposure_program` - Exposure mode (Manual, Aperture priority, Shutter priority, etc.)
- `focal_length_35mm` - Focal length in 35mm equivalent
- `digital_zoom_ratio` - Digital zoom ratio
- `exposure_mode` - Exposure mode (Auto, Manual, Auto bracket)
- `white_balance` - White balance setting (Auto, Manual)
- `focus_mode` - Focus mode (AF-S, AF-C, Manual, etc.)

**New Species Information Fields:**
- `latin_name` - Scientific/Latin name of the species
- `uk_distribution` - Where the species can be found in the UK
- `similar_species` - Other species that may be confused with this one
- `breeding_season` - Breeding timeframes
- `habitat` - Preferred habitats

### 2. Code Updates

**Files Modified:**
1. `config/schema.sql` - Updated table definitions
2. `database/add_enhanced_exif_fields.sql` - Migration script for existing databases
3. `src/Exif/ExifExtractor.php` - Added extraction methods for new EXIF fields
4. `src/Exif/ExifData.php` - Updated data class with new properties
5. `src/Database/Repository/ExifRepository.php` - Updated insert/update/hydrate methods
6. `public/media.php` - Enhanced display of EXIF and species information
7. `public/css/dark-theme.css` - Added styling for Latin name

### 3. EXIF Display Format

The EXIF information is now displayed:
- **Below the image** (not in sidebar)
- **2-column grid layout** for better space utilization
- **Font size: 11px** (2 sizes smaller than default)
- **Comprehensive fields** including all camera settings

**Fields Displayed (in order):**
1. Filename
2. Make (Camera manufacturer)
3. Model (Camera model)
4. Software (Firmware version)
5. DateTime (When photo was taken)
6. FNumber (Aperture)
7. Exposure Program
8. ISO Speed
9. Focal Length
10. Focal Length (35mm equivalent)
11. Digital Zoom
12. Exposure Mode
13. White Balance
14. Exposure Time (Shutter speed)
15. Image Quality (Sharpness score)
16. Focus Mode

### 4. Species Information Enhancement

The species information sidebar now includes:
- **Latin Name** - Displayed prominently in italic with accent color
- **Description** - General information about the species
- **UK Distribution** - Specific locations where species can be found
- **Habitat** - Preferred environments
- **Similar Species** - Species that may be confused with this one
- **Breeding Season** - Timeframes for breeding activity

### 5. Migration Instructions

For existing databases, run the migration script:

```bash
mysql -u username -p database_name < database/add_enhanced_exif_fields.sql
```

Or via PHP:
```bash
php -r "
\$db = new PDO('mysql:host=localhost;dbname=image_gallery_cms', 'user', 'pass');
\$sql = file_get_contents('database/add_enhanced_exif_fields.sql');
\$db->exec(\$sql);
echo 'Migration completed successfully';
"
```

### 6. Data Entry

To populate the enhanced species information:
1. Go to Admin Panel → Media Library
2. Click "Edit" on any media item
3. Scroll to "Species Information" section
4. Fill in the new fields:
   - Latin Name
   - UK Distribution
   - Similar Species
   - Breeding Season
   - Habitat

The enrichment service can also be updated to automatically fetch this information from Wikipedia or other sources.

## Visual Changes

### Before:
- EXIF data in sidebar with limited fields
- Basic species description only
- No Latin name or detailed habitat information

### After:
- EXIF data below image in compact 2-column format
- All camera settings visible (15+ fields)
- Latin name prominently displayed
- Comprehensive species information including:
  - UK distribution
  - Similar species
  - Breeding season
  - Habitat details

## Benefits

1. **More Professional** - Comprehensive technical information
2. **Better Layout** - EXIF below image frees up sidebar space
3. **Educational** - Detailed species information helps viewers learn
4. **UK-Focused** - Specific UK distribution information
5. **Identification Help** - Similar species section prevents confusion
6. **Seasonal Context** - Breeding season information adds context

## Example Display

```
[Image Display Area]

Technical Information
┌─────────────────────────────────────────────────────────┐
│ Filename: DSC_1234.jpg    │ Make: NIKON CORPORATION     │
│ Model: COOLPIX P1000      │ Software: V1.6              │
│ DateTime: 2023:06:02      │ FNumber: f/8.0              │
│ Exposure: Shutter priority│ ISO: 320                    │
│ Focal Length: 503.0mm     │ 35mm Equiv: 2800mm          │
│ Digital Zoom: 0.00x       │ Exposure Mode: Auto         │
│ White Balance: Auto       │ Focus Mode: AF-S            │
└─────────────────────────────────────────────────────────┘

[Sidebar]
Species Information
─────────────────────
Eurasian Jay
Garrulus glandarius

[Description text...]

UK Distribution: Found throughout England, Wales, and southern Scotland...
Habitat: Deciduous and mixed woodlands, parks, and large gardens...
Similar Species: Can be confused with Siberian Jay in northern regions...
Breeding Season: April to July
```

## Next Steps

1. Update the admin edit page to include fields for the new species information
2. Consider integrating with wildlife databases for automatic species data
3. Add image examples of similar species
4. Create a species identification guide page
5. Add seasonal migration patterns if applicable

