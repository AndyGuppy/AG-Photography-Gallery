# Setup Instructions for Image Gallery CMS

## Quick Access URLs (Current Setup)

Your project is located at: `C:\Users\andre\Downloads\xampp\xampp\htdocs\AG_Phtography`

Access the site at:
- **Home Page**: http://localhost/AG_Phtography/public/index.php
- **Gallery**: http://localhost/AG_Phtography/public/gallery.php
- **Admin Login**: http://localhost/AG_Phtography/public/admin/login.php
- **Admin Dashboard**: http://localhost/AG_Phtography/public/admin/index.php

## Option 1: Virtual Host Setup (Recommended - Clean URLs)

This will let you access the site at **http://gallery.local** instead of the long URL.

### Step 1: Add Virtual Host to Apache

1. Open XAMPP Control Panel
2. Click "Config" next to Apache
3. Select "Apache (httpd-vhosts.conf)"
4. Add this at the end of the file:

```apache
<VirtualHost *:80>
    ServerName gallery.local
    DocumentRoot "C:/Users/andre/Downloads/xampp/xampp/htdocs/AG_Phtography/public"
    
    <Directory "C:/Users/andre/Downloads/xampp/xampp/htdocs/AG_Phtography/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog "logs/gallery-error.log"
    CustomLog "logs/gallery-access.log" common
</VirtualHost>
```

5. Save and close the file

### Step 2: Edit Windows Hosts File

1. Open Notepad as Administrator (Right-click → Run as administrator)
2. Open file: `C:\Windows\System32\drivers\etc\hosts`
3. Add this line at the end:

```
127.0.0.1 gallery.local
```

4. Save and close

### Step 3: Restart Apache

1. In XAMPP Control Panel, click "Stop" for Apache
2. Wait 2 seconds
3. Click "Start" for Apache

### Step 4: Access Your Site

Now you can access:
- **Home**: http://gallery.local/
- **Gallery**: http://gallery.local/gallery.php
- **Admin Login**: http://gallery.local/admin/login.php
- **Admin Dashboard**: http://gallery.local/admin/index.php

## Option 2: Simple Access (No Configuration Needed)

Just use these URLs directly:
- http://localhost/AG_Phtography/public/index.php
- http://localhost/AG_Phtography/public/admin/login.php

## Database Setup

Make sure your database is configured in `config/database.php`:

```php
return [
    'host' => 'localhost',
    'port' => '3306',
    'database' => 'image_gallery_cms',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];
```

Run the schema file to create tables:
1. Open phpMyAdmin: http://localhost/phpmyadmin
2. Create database: `image_gallery_cms`
3. Import: `config/schema.sql`

## Default Admin Login

After running the setup script, use:
- **Username**: admin
- **Password**: admin123

Change this immediately after first login!

## Troubleshooting

### 404 Not Found
- Make sure Apache is running in XAMPP
- Check that mod_rewrite is enabled in Apache
- Verify the file paths in the URLs

### Database Connection Error
- Start MySQL in XAMPP Control Panel
- Check database credentials in `config/database.php`
- Make sure database `image_gallery_cms` exists

### Permission Errors
- Make sure `uploads` folder has write permissions
- On Windows, right-click folder → Properties → Security → Edit → Add write permissions

## Need Help?

If you encounter any issues, check:
1. Apache error log: `C:\Users\andre\Downloads\xampp\xampp\apache\logs\error.log`
2. PHP error log: Check XAMPP control panel for PHP errors
3. Browser console: Press F12 to see JavaScript errors
