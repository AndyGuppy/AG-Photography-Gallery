# Login Fix Guide

## Problem
Admin login not working with username `admin` and password `admin123`.

## Root Cause
The `sessions` table was missing from the database after the rebuild.

## Solution Steps

### Step 1: Start MySQL
1. Open XAMPP Control Panel
2. Click "Start" next to MySQL
3. Wait for MySQL to show "Running" status

### Step 2: Create Sessions Table
Run this command in the project directory:
```bash
php create_sessions_table.php
```

You should see:
```
Database connected
Creating sessions table...
✓ Sessions table created successfully
```

### Step 3: Verify Admin User
Run this command to verify the admin user exists:
```bash
php test_login_db.php
```

You should see:
```
Database connected
Users in admin_user table: 1
- Username: admin
  Created: [timestamp]
Testing password verification for 'admin'...
✓ Password 'admin123' verifies correctly
```

If the admin user doesn't exist, run:
```bash
php fix_login.php
```

### Step 4: Test Login
1. Open your browser
2. Go to: `http://localhost/AG_Phtography/public/admin/login.php`
3. Enter credentials:
   - Username: `admin`
   - Password: `admin123`
4. Click "Sign In"

### Step 5: Clear Browser Cache (if login still fails)
1. Open browser developer tools (F12)
2. Right-click the refresh button
3. Select "Empty Cache and Hard Reload"
4. Try logging in again

## Troubleshooting

### MySQL Won't Start
If MySQL crashes or won't start in XAMPP:

1. Check the MySQL error log in XAMPP Control Panel (click "Logs" button)
2. Common issues:
   - Port 3306 already in use
   - Corrupted data files
   - Insufficient permissions

### "Table 'sessions' doesn't exist"
Run:
```bash
php create_sessions_table.php
```

### "No users in admin_user table"
Run:
```bash
php fix_login.php
```

### "Invalid username or password"
1. Verify you're using lowercase: `admin` and `admin123`
2. Clear browser cookies
3. Try incognito/private browsing mode
4. Run `php test_full_login.php` to test the authentication system

## Files Created for Troubleshooting

- `create_sessions_table.php` - Creates the missing sessions table
- `fix_login.php` - Recreates the admin user with correct password
- `test_login_db.php` - Tests database connection and admin user
- `test_full_login.php` - Tests the complete authentication system
- `start_mysql.bat` - Helper script to start MySQL and create sessions table

## Default Credentials

**Username:** `admin`  
**Password:** `admin123`

⚠️ **IMPORTANT:** Change the admin password after logging in!
