# MySQL Won't Stay Running - Troubleshooting Guide

Your MySQL starts successfully but immediately shuts down. Here are solutions:

## Solution 1: Check for Port Conflict (Most Likely)

1. Open Command Prompt as Administrator
2. Run: `netstat -ano | findstr :3306`
3. If you see a result, another program is using port 3306
4. To fix:
   - Find the PID (last column)
   - Open Task Manager
   - Go to Details tab
   - Find the process with that PID
   - End that process
   - Try starting MySQL again

## Solution 2: Delete Lock Files

1. Stop MySQL in XAMPP
2. Go to: `C:\Users\andre\Downloads\xampp\xampp\mysql\data`
3. Delete these files (BACKUP FIRST!):
   - `ibtmp1`
   - `aria_log_control`
   - `aria_log.00000001`
   - Any `.pid` files
4. Start MySQL again

## Solution 3: Check Windows Services

1. Press Win + R
2. Type: `services.msc`
3. Look for "MySQL" service
4. If it exists and is running:
   - Right-click → Stop
   - Set Startup Type to "Manual" or "Disabled"
5. Try starting MySQL from XAMPP again

## Solution 4: Run MySQL Manually to See Error

1. Open Command Prompt as Administrator
2. Navigate to: `cd C:\Users\andre\Downloads\xampp\xampp\mysql\bin`
3. Run: `mysqld.exe --console`
4. Watch for error messages
5. Press Ctrl+C to stop when done

## Solution 5: Reset MySQL Data Directory

**WARNING: This deletes all databases!**

1. Stop MySQL
2. Rename folder: `C:\Users\andre\Downloads\xampp\xampp\mysql\data` to `data_old`
3. Copy folder: `C:\Users\andre\Downloads\xampp\xampp\mysql\backup` to `data`
4. Start MySQL
5. Run: `php rebuild_database.php`

## Solution 6: Check Antivirus/Firewall

- Temporarily disable antivirus
- Add MySQL to firewall exceptions:
  - `C:\Users\andre\Downloads\xampp\xampp\mysql\bin\mysqld.exe`

## Quick Test

Run this in PowerShell:
```powershell
cd C:\Users\andre\Downloads\xampp\xampp\mysql\bin
.\mysqld.exe --console
```

Watch for errors. Common ones:
- "Port 3306 is already in use" → Port conflict
- "Can't create test file" → Permission issue
- "Table doesn't exist" → Corrupt data files

## After MySQL Starts

Once MySQL is running, rebuild the database:
```bash
php rebuild_database.php
```
