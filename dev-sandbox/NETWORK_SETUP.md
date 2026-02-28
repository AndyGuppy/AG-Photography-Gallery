# Using Dev Sandbox on Network Share

## Recommended Setup for Multiple PCs

### Option 1: Shared Source, Local Execution (RECOMMENDED)

This gives you the best performance while sharing code across PCs.

#### On Each PC:

1. **Clone/Copy to Local Drive:**
   ```cmd
   # Copy from network to local
   robocopy \\GuppyTV\Dev_Ops\dev-sandbox C:\Dev\dev-sandbox /E /COPYALL
   ```

2. **Work Locally:**
   ```cmd
   cd C:\Dev\dev-sandbox
   start.bat
   ```

3. **Sync Changes Back to Network:**
   ```cmd
   # After making changes, sync back
   robocopy C:\Dev\dev-sandbox\projects \\GuppyTV\Dev_Ops\dev-sandbox\projects /E /COPYALL
   ```

#### Advantages:
- ✅ Fast Docker performance (local disk)
- ✅ Shared code repository (network)
- ✅ Each PC has its own .env file
- ✅ No network latency issues

---

### Option 2: Direct Network Access (SIMPLER BUT SLOWER)

Run directly from the network share.

#### Setup:

1. **Configure Docker Desktop on Each PC:**
   - Open Docker Desktop
   - Settings → Resources → File Sharing
   - Add: `\\GuppyTV\Dev_Ops`
   - Apply & Restart

2. **Map Network Drive (Optional but Recommended):**
   ```cmd
   # Map as Z: drive for easier access
   net use Z: \\GuppyTV\Dev_Ops /persistent:yes
   ```

3. **Access from Any PC:**
   ```cmd
   cd Z:\dev-sandbox
   start.bat
   ```

#### Advantages:
- ✅ Simple setup
- ✅ Always in sync
- ✅ Single source of truth

#### Disadvantages:
- ❌ Slower performance
- ❌ Network dependency
- ❌ Potential file locking issues

---

### Option 3: Git Repository (BEST FOR COLLABORATION)

Use Git to sync between PCs.

#### Initial Setup on Network Share:

```cmd
cd \\GuppyTV\Dev_Ops\dev-sandbox
git init
git add .
git commit -m "Initial commit"
```

#### On Each PC:

```cmd
# Clone to local drive
cd C:\Dev
git clone \\GuppyTV\Dev_Ops\dev-sandbox

# Work locally
cd dev-sandbox
start.bat

# When done, commit and push
git add .
git commit -m "Added new feature"
git push
```

#### On Other PCs:

```cmd
cd C:\Dev\dev-sandbox
git pull
```

#### Advantages:
- ✅ Version control
- ✅ Fast local performance
- ✅ Track changes
- ✅ Easy collaboration
- ✅ Can revert mistakes

---

## Network Share Configuration

### Windows File Sharing Setup

#### On the Host PC (GuppyTV):

1. **Share the Folder:**
   - Right-click `Dev_Ops` folder
   - Properties → Sharing → Advanced Sharing
   - Check "Share this folder"
   - Permissions → Add your user accounts
   - Grant "Full Control"

2. **Set NTFS Permissions:**
   - Security tab
   - Edit → Add users
   - Grant "Full Control"

#### On Client PCs:

1. **Map Network Drive:**
   ```cmd
   net use Z: \\GuppyTV\Dev_Ops /persistent:yes
   ```

2. **Test Access:**
   ```cmd
   dir Z:\dev-sandbox
   ```

---

## Docker Volumes on Network Share

### Important Notes:

1. **Volume Performance:**
   - Docker volumes on network shares are SLOW
   - Database containers especially affected
   - Consider keeping volumes local

2. **Recommended Volume Strategy:**

   Edit `docker-compose.yml` to use local volumes:

   ```yaml
   volumes:
     # Use local paths for better performance
     mysql-data:
       driver: local
       driver_opts:
         type: none
         o: bind
         device: C:/Docker/volumes/mysql-data
     
     postgres-data:
       driver: local
       driver_opts:
         type: none
         o: bind
         device: C:/Docker/volumes/postgres-data
   ```

3. **Projects Folder:**
   - Keep `projects/` on network share for code sharing
   - Keep Docker volumes local for performance

---

## Sync Scripts

### Sync TO Network (After Working Locally)

**sync-to-network.bat:**
```batch
@echo off
echo Syncing local changes to network...
robocopy C:\Dev\dev-sandbox\projects \\GuppyTV\Dev_Ops\dev-sandbox\projects /E /COPYALL /XO
echo Sync complete!
pause
```

### Sync FROM Network (Before Starting Work)

**sync-from-network.bat:**
```batch
@echo off
echo Syncing network changes to local...
robocopy \\GuppyTV\Dev_Ops\dev-sandbox\projects C:\Dev\dev-sandbox\projects /E /COPYALL /XO
echo Sync complete!
pause
```

### Auto-Sync Script

**auto-sync.bat:**
```batch
@echo off
:loop
echo Syncing...
robocopy C:\Dev\dev-sandbox\projects \\GuppyTV\Dev_Ops\dev-sandbox\projects /E /COPYALL /XO /R:1 /W:1
timeout /t 300 /nobreak
goto loop
```

---

## Troubleshooting Network Issues

### "Access Denied"

```cmd
# Check network credentials
net use \\GuppyTV\Dev_Ops /user:YourUsername YourPassword

# Or prompt for credentials
net use \\GuppyTV\Dev_Ops /user:YourUsername *
```

### "Path Not Found"

```cmd
# Verify network path
ping GuppyTV
net view \\GuppyTV
```

### Docker Can't Access Network Path

1. Ensure Docker Desktop has network path in File Sharing
2. Restart Docker Desktop
3. Try mapping as network drive first

### Slow Performance

1. Use Option 1 (local execution)
2. Keep only `projects/` on network
3. Keep Docker volumes local
4. Use SSD on local machine

---

## Best Practices

### DO:
- ✅ Keep code in `projects/` on network share
- ✅ Run Docker containers from local drive
- ✅ Use Git for version control
- ✅ Each PC has its own `.env` file
- ✅ Sync regularly

### DON'T:
- ❌ Run databases directly from network share
- ❌ Share `.env` files (security risk)
- ❌ Commit `.env` to Git
- ❌ Run containers while network is unstable

---

## Recommended Setup Summary

**For Best Performance:**

1. Store sandbox on network: `\\GuppyTV\Dev_Ops\dev-sandbox`
2. Clone to local on each PC: `C:\Dev\dev-sandbox`
3. Work locally, sync when needed
4. Use Git for version control (optional but recommended)

**Commands:**

```cmd
# Initial setup on each PC
robocopy \\GuppyTV\Dev_Ops\dev-sandbox C:\Dev\dev-sandbox /E /COPYALL

# Daily workflow
cd C:\Dev\dev-sandbox
start.bat
# ... do your work ...
stop.bat

# Sync changes back
robocopy C:\Dev\dev-sandbox\projects \\GuppyTV\Dev_Ops\dev-sandbox\projects /E /COPYALL
```

This gives you fast local performance with network backup and sharing!
