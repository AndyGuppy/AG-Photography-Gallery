# Fix MySQL Crash in XAMPP

MySQL crashed unexpectedly. Here are solutions to try:

## Solution 1: Delete MySQL Lock Files (Most Common Fix)

1. Stop MySQL in XAMPP Control Panel (if it's running)
2. Navigate to: `C:\Users\andre\Downloads\xampp\xampp\mysql\data`
3. Delete these files if they exist:
   - `ibdata1`
   - `ib_logfile0`
   - `ib_logfile1`
   - Any `.err` files
4. **IMPORTANT**: Before deleting, backup the `data` folder!
5. Start MySQL again

## Solution 2: Check Port Conflict

1. Open XAMPP Control Panel
2. Click "Netstat" button
3. Check if port 3306 is being used by another program
4. If yes, either:
   - Stop the other program using port 3306
   - Or change MySQL port in `my.ini`

## Solution 3: Restore from Backup

1. Stop MySQL
2. Navigate to: `C:\Users\andre\Downloads\xampp\xampp\mysql`
3. Rename `data` folder to `data_old`
4. Copy the `backup` folder and rename it to `data`
5. Start MySQL

## Solution 4: Check MySQL Error Log

1. Open: `C:\Users\andre\Downloads\xampp\xampp\mysql\data\mysql_error.log`
2. Look at the last few lines for specific error messages
3. Search for the error online for specific solutions

## Solution 5: Repair MySQL Installation

If none of the above work:

1. Stop all XAMPP services
2. Backup your database (if accessible)
3. Uninstall XAMPP
4. Reinstall XAMPP
5. Restore your database backup

## Quick Fix Command (Run in PowerShell as Administrator)

```powershell
# Stop MySQL process
Stop-Process -Name "mysqld" -Force -ErrorAction SilentlyContinue

# Wait a moment
Start-Sleep -Seconds 2

# Then start MySQL from XAMPP Control Panel
```

## Prevention

- Always stop MySQL properly before shutting down your computer
- Don't force-close XAMPP
- Keep regular database backups
