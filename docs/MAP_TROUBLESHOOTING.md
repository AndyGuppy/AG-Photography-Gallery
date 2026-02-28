# Map Troubleshooting Guide

## Issue: Map Not Showing

### Quick Diagnosis

1. **Test if Leaflet works**: Open `http://localhost/AG_Phtography/public/test_map.html`
   - If you see a map with a marker, Leaflet is working fine
   - If not, there's a JavaScript/CDN issue

2. **Check if you have geotagged images**: Run `php check_map_data.php`
   - Should show: "Geotagged images: 6" (or more)
   - If it shows 0, you need to upload images with GPS data

3. **Check map debug page**: Open `http://localhost/AG_Phtography/public/map_debug.php`
   - Should show JSON data with GPS coordinates
   - If it shows an error, there's a database issue

### Common Issues and Solutions

#### Issue 1: "No Geotagged Images" Message
**Cause**: No images in database have GPS coordinates

**Solution**:
- Upload images that contain GPS EXIF data (photos taken with GPS-enabled camera/phone)
- The existing Curlew images should have GPS data
- Run: `php check_map_data.php` to verify

#### Issue 2: Map Div is Blank/Empty
**Cause**: JavaScript error or Leaflet not loading

**Solutions**:
1. Open browser console (F12) and check for errors
2. Check if Leaflet CDN is accessible
3. Try the test map: `http://localhost/AG_Phtography/public/test_map.html`
4. Clear browser cache and reload

#### Issue 3: Map Shows But No Markers
**Cause**: GPS coordinates are outside UK bounds or invalid

**Check**:
```bash
php check_map_data.php
```

The coordinates should be within UK bounds:
- Latitude: 49.9 to 60.9
- Longitude: -8.2 to 1.8

#### Issue 4: Database Connection Error
**Cause**: MySQL not running or database doesn't exist

**Solution**:
1. Start MySQL in XAMPP Control Panel
2. Run: `php create_sessions_table.php` (if sessions table is missing)
3. Verify database exists: `image_gallery_cms`

### Map URLs

- **Public Map**: `http://localhost/AG_Phtography/public/map.php`
- **Admin Map**: `http://localhost/AG_Phtography/public/admin/map.php` (requires login)
- **Test Map**: `http://localhost/AG_Phtography/public/test_map.html`
- **Debug Page**: `http://localhost/AG_Phtography/public/map_debug.php`

### Expected Behavior

When working correctly, you should see:
1. Map statistics showing number of geotagged images
2. Interactive map centered on UK
3. Markers/clusters showing image locations
4. Clicking markers shows image thumbnail and name
5. "View Details" link to see full image

### Current Database Status

Run this to check current status:
```bash
php check_map_data.php
```

Expected output:
```
Database connected

Total media items: 6
Total EXIF records: 6
Geotagged images: 6

Sample geotagged images:
- Curlew: (56.19396333, -2.99851000)
...
```

### Browser Console Errors

If you see JavaScript errors in the console:

**"L is not defined"**
- Leaflet library didn't load
- Check internet connection (CDN)
- Try test_map.html

**"Cannot read property 'lat' of undefined"**
- GPS coordinates are null/invalid
- Check database with check_map_data.php

**"Failed to load resource"**
- Image paths are incorrect
- Check with check_thumbnail_paths.php

### Still Not Working?

1. Clear browser cache completely
2. Try incognito/private browsing mode
3. Check Apache error logs
4. Verify MySQL is running
5. Run all diagnostic scripts:
   ```bash
   php check_map_data.php
   php check_thumbnail_paths.php
   ```
6. Open browser console (F12) and check for errors
7. Try the test map first: `test_map.html`
