# Docker Setup Summary

## What You Need to Do

### 1. Install Docker Desktop (One-Time Setup)

**Quick Steps:**
1. Download: https://www.docker.com/products/docker-desktop/
2. Run installer as Administrator
3. Restart computer
4. Start Docker Desktop
5. Wait for whale icon in system tray

**Detailed Guide:** See `INSTALL_DOCKER.md`

### 2. Verify Installation

Run this script:
```cmd
cd \\GuppyTV\Dev_Ops\dev-sandbox
check-docker.bat
```

### 3. Start Your Dev Sandbox

Once Docker is running:
```cmd
cd \\GuppyTV\Dev_Ops\dev-sandbox
start.bat
```

## Why Docker?

Your dev sandbox uses Docker to run:
- PHP 8.2
- Python 3.11
- Ruby 3.2
- Node.js 20 (React & Angular)
- Android SDK 34
- MySQL 8.0
- PostgreSQL 15
- phpMyAdmin
- pgAdmin

All isolated, no conflicts with your system!

## Installation Time

- Download: 5 minutes
- Install: 10 minutes
- First start: 3 minutes
- **Total: ~20 minutes**

## System Requirements

- Windows 10 64-bit (Build 19041+) or Windows 11
- 4 GB RAM minimum (8 GB recommended)
- 20 GB free disk space
- Virtualization enabled in BIOS

## Troubleshooting Scripts

I've created helper scripts:

- **check-docker.bat** - Check if Docker is installed and running
- **install-wsl.bat** - Install WSL 2 if needed (run as Admin)
- **INSTALL_DOCKER.md** - Complete installation guide

## Quick Troubleshooting

### Docker not installed?
→ Download from https://www.docker.com/products/docker-desktop/

### Docker not running?
→ Open Docker Desktop from Start Menu

### WSL 2 error?
→ Run `install-wsl.bat` as Administrator

### Virtualization error?
→ Enable in BIOS (see INSTALL_DOCKER.md)

## After Docker is Running

Your sandbox will work perfectly:

```cmd
cd \\GuppyTV\Dev_Ops\dev-sandbox
start.bat
```

Then access:
- PHP: http://localhost:8080
- Python: http://localhost:5000
- Ruby: http://localhost:3000
- React: http://localhost:3001
- Angular: http://localhost:4200
- phpMyAdmin: http://localhost:8081
- pgAdmin: http://localhost:8082

## Need Help?

1. Read `INSTALL_DOCKER.md` for detailed instructions
2. Run `check-docker.bat` to diagnose issues
3. Check Docker Desktop is running (whale icon in system tray)

Docker Desktop is free for personal use and includes everything you need!
