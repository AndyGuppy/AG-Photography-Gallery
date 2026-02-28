# Enable PHP Extensions for Image Gallery CMS

## Required Extensions

The Image Gallery CMS requires the following PHP extensions:

1. **gd** - Image processing (thumbnails, sharpness analysis)
2. **exif** - EXIF data extraction from images
3. **pdo** - Database connectivity
4. **pdo_sqlite** - SQLite database support
5. **mbstring** - Multi-byte string handling
6. **fileinfo** - File type detection
7. **curl** - Web enrichment API calls

## How to Enable Extensions in XAMPP

### Step 1: Locate php.ini

The php.ini file is located at:
```
C:\xampp\php\php.ini
```

### Step 2: Open php.ini in a Text Editor

Right-click the file and select "Open with Notepad" or your preferred text editor.

### Step 3: Find and Uncomment Extensions

Search for each extension in the file. They will look like this:
```ini
;extension=gd
;extension=exif
;extension=mbstring
;extension=curl
```

Remove the semicolon (`;`) at the beginning of each line:
```ini
extension=gd
extension=exif
extension=mbstring
extension=curl
```

### Step 4: Save the File

Save the php.ini file.

### Step 5: Restart Apache

1. Open XAMPP Control Panel
2. Click "Stop" next to Apache
3. Wait a few seconds
4. Click "Start" next to Apache

### Step 6: Verify Extensions

Visit this URL to check if extensions are enabled:
```
http://localhost/AG_Phtography/public/admin/check_php_extensions.php
```

All required extensions should show "✓ Enabled" in green.

## What Happens Without Extensions?

The system will still work with limited functionality:

- **Without GD**: 
  - No thumbnail generation (original images used instead)
  - No sharpness analysis
  - No image enhancement

- **Without EXIF**: 
  - No GPS coordinates
  - No camera metadata
  - No date/time information

- **Without CURL**: 
  - No web enrichment (Wikipedia, Geonames)
  - Manual metadata entry only

## Quick Test

After enabling extensions, try uploading an image:
```
http://localhost/AG_Phtography/public/admin/upload.php
```

If successful, you should see:
- Upload progress bar
- Success message
- Sharpness analysis results
- Image appears in dashboard and gallery

## Troubleshooting

### Extensions Still Not Loading

1. Make sure you edited the correct php.ini file
2. Check XAMPP Control Panel > Apache > Config > PHP (php.ini)
3. Verify Apache restarted successfully
4. Check Apache error log for issues

### Can't Find Extension Line

Some extensions might not be listed in php.ini. Add them manually:
```ini
extension=gd
extension=exif
extension=mbstring
extension=curl
```

### Apache Won't Start

1. Check if another program is using port 80
2. Review Apache error log in XAMPP Control Panel
3. Verify php.ini syntax is correct (no typos)
