# Docker Desktop Installation Guide

## Step-by-Step Installation

### Step 1: Download Docker Desktop

1. Open your web browser
2. Go to: **https://www.docker.com/products/docker-desktop/**
3. Click the big blue button: **Download for Windows**
4. Save the file: `Docker Desktop Installer.exe`

### Step 2: Run the Installer

1. Find the downloaded file (usually in Downloads folder)
2. **Right-click** on `Docker Desktop Installer.exe`
3. Select **Run as administrator**
4. Click **Yes** when Windows asks for permission

### Step 3: Installation Options

When the installer starts:

1. ✅ Check **"Use WSL 2 instead of Hyper-V"** (recommended)
2. ✅ Check **"Add shortcut to desktop"**
3. Click **OK**
4. Wait for installation (5-10 minutes)

### Step 4: Restart Computer

1. When installation completes, click **Close and restart**
2. Your computer will restart
3. Wait for Windows to fully load

### Step 5: Start Docker Desktop

1. After restart, Docker Desktop should start automatically
2. If not, click the **Docker Desktop** icon on your desktop
3. Wait for Docker to start (you'll see a whale icon in system tray)
4. First start takes 2-3 minutes

### Step 6: Accept Terms

1. Docker Desktop will open
2. Accept the **Service Agreement**
3. You may be asked to sign in (you can skip this)
4. Click **Skip tutorial** or complete it if you want

### Step 7: Verify Installation

Open Command Prompt and run:

```cmd
docker --version
docker compose version
```

You should see version numbers like:
```
Docker version 24.0.x
Docker Compose version v2.x.x
```

## Troubleshooting

### Issue: "WSL 2 installation is incomplete"

**Solution:**

1. Open **PowerShell as Administrator**
2. Run these commands:
   ```powershell
   wsl --install
   wsl --set-default-version 2
   ```
3. Restart your computer
4. Start Docker Desktop again

### Issue: "Hardware assisted virtualization is not enabled"

**Solution:**

1. Restart your computer
2. Press **F2**, **F10**, **Del**, or **Esc** during boot (depends on your PC)
3. Look for **BIOS Setup** or **UEFI Settings**
4. Find **Virtualization Technology** (might be under Advanced or CPU settings)
5. Enable it (might be called Intel VT-x, AMD-V, or SVM)
6. Save and exit BIOS
7. Start Docker Desktop

### Issue: "Docker Desktop requires Windows 10 version 2004 or higher"

**Solution:**

1. Press **Windows Key + I** to open Settings
2. Go to **Update & Security** → **Windows Update**
3. Click **Check for updates**
4. Install all available updates
5. Restart and try Docker Desktop again

### Issue: "This application requires Windows 10 Pro, Enterprise, or Education"

**Solution for Windows 10 Home:**

1. Update Windows to version 2004 or higher
2. Enable WSL 2:
   ```cmd
   wsl --install
   ```
3. Restart computer
4. Install Docker Desktop (it will use WSL 2 backend)

## System Requirements

### Minimum Requirements:

- **OS**: Windows 10 64-bit (Build 19041+) or Windows 11
- **RAM**: 4 GB minimum (8 GB recommended)
- **CPU**: 64-bit processor with virtualization support
- **Disk**: 20 GB free space

### Check Your Windows Version:

1. Press **Windows Key + R**
2. Type: `winver`
3. Press Enter
4. Check the version number

You need at least: **Version 2004 (Build 19041)**

## After Installation

### Configure Docker Desktop:

1. Open **Docker Desktop**
2. Click the **Settings** gear icon (top right)
3. Go to **Resources** → **Advanced**
4. Set:
   - **CPUs**: 2 or more
   - **Memory**: 4 GB or more
   - **Disk**: 20 GB or more
5. Click **Apply & Restart**

### Add Network Share (for your sandbox):

1. In Docker Desktop Settings
2. Go to **Resources** → **File Sharing**
3. Click **+** button
4. Add: `\\GuppyTV\Dev_Ops`
5. Click **Apply & Restart**

## Test Docker is Working

Open Command Prompt and run:

```cmd
docker run hello-world
```

You should see:
```
Hello from Docker!
This message shows that your installation appears to be working correctly.
```

## Start Your Dev Sandbox

Once Docker is working:

```cmd
cd \\GuppyTV\Dev_Ops\dev-sandbox
start.bat
```

## Getting Help

### Docker Desktop Not Starting?

1. Check system tray for whale icon
2. Right-click whale icon → **Restart**
3. If still not working, restart your computer

### Still Having Issues?

1. Open Docker Desktop
2. Click **Troubleshoot** (bug icon)
3. Click **Reset to factory defaults**
4. Restart Docker Desktop

## Quick Reference

**Download**: https://www.docker.com/products/docker-desktop/

**Documentation**: https://docs.docker.com/desktop/install/windows-install/

**System Requirements**: https://docs.docker.com/desktop/install/windows-install/#system-requirements

## What Docker Desktop Includes

✅ Docker Engine - Runs containers
✅ Docker Compose - Manages multi-container apps
✅ Docker CLI - Command line tools
✅ Kubernetes - Container orchestration (optional)
✅ GUI - Easy container management

## Next Steps After Installation

1. ✅ Docker Desktop installed and running
2. ✅ Verified with `docker --version`
3. ✅ Configured resources (4GB RAM minimum)
4. ✅ Added network share to file sharing
5. ✅ Ready to start dev sandbox!

```cmd
cd \\GuppyTV\Dev_Ops\dev-sandbox
start.bat
```

Your multi-language development environment will be ready in minutes! 🚀
