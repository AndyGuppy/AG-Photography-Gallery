# Push to GitHub Guide - For Andy Guppy

## Quick Option (Automated)

Run this script from the project directory:

```bash
cd php/AG_Gallery/AG_Photography
push-to-github.bat
```

Then follow the on-screen instructions.

## Manual Option (Step-by-Step)

### Step 1: Clean Up Development Files

```bash
cd php/AG_Gallery/AG_Photography
php prepare-for-github.php
```

Type `yes` when prompted to remove development files.

### Step 2: Verify No Sensitive Files

```bash
# Make sure .env is NOT present
dir .env
# Should show "File Not Found"

# Verify .env.example exists
dir .env.example
# Should show the file
```

### Step 3: Initialize Git Repository

```bash
git init
```

### Step 4: Add All Files

```bash
git add .
```

### Step 5: Check What Will Be Committed

```bash
git status
```

Verify:
- ✅ .env is NOT listed
- ✅ uploads/ is NOT listed (or only .gitkeep)
- ✅ vendor/ is NOT listed
- ✅ All documentation files ARE listed

### Step 6: Create Initial Commit

```bash
git commit -m "Initial commit: AG Photography Gallery v1.0.0

- Multi-format image upload support (JPEG, PNG, RAW, Video)
- Automatic EXIF extraction (15+ fields)
- Species information enrichment from BTO and Wikipedia
- Sharpness analysis and enhancement
- GPS map visualization
- Dark theme UI
- Admin panel with secure authentication
- Comprehensive documentation and installation script"
```

### Step 7: Rename Branch to Main

```bash
git branch -M main
```

### Step 8: Create GitHub Repository

1. Go to: https://github.com/new
2. Fill in:
   - **Repository name**: `ag-photography-gallery`
   - **Description**: `Professional wildlife photography gallery CMS with automatic EXIF extraction and species information enrichment`
   - **Visibility**: Choose Public or Private
   - **DO NOT** check "Initialize this repository with a README"
   - **DO NOT** add .gitignore or license (we already have them)
3. Click **"Create repository"**

### Step 9: Add Remote and Push

GitHub will show you commands. Use these:

#### Option A: HTTPS (Recommended for Windows)

```bash
git remote add origin https://github.com/AndyGuppy/ag-photography-gallery.git
git push -u origin main
```

You'll be prompted for:
- **Username**: `AndyGuppy`
- **Password**: Use a Personal Access Token (see below)

#### Option B: SSH (If you have SSH keys setup)

```bash
git remote add origin git@github.com:AndyGuppy/ag-photography-gallery.git
git push -u origin main
```

### Step 10: Verify on GitHub

1. Go to: https://github.com/AndyGuppy/ag-photography-gallery
2. Verify:
   - ✅ README.md displays correctly
   - ✅ All files are present
   - ✅ .env is NOT present
   - ✅ LICENSE is recognized

## Creating a Personal Access Token (for HTTPS)

If you don't have a token:

1. Go to: https://github.com/settings/tokens
2. Click **"Generate new token"** → **"Generate new token (classic)"**
3. Fill in:
   - **Note**: `AG Photography Gallery`
   - **Expiration**: Choose duration (90 days recommended)
   - **Scopes**: Check `repo` (full control of private repositories)
4. Click **"Generate token"**
5. **COPY THE TOKEN** (you won't see it again!)
6. Use this token as your password when pushing

## After Pushing

### 1. Create a Release

1. Go to: https://github.com/AndyGuppy/ag-photography-gallery/releases
2. Click **"Create a new release"**
3. Fill in:
   - **Tag**: `v1.0.0`
   - **Release title**: `AG Photography Gallery v1.0.0`
   - **Description**: Copy from CHANGELOG.md
4. Click **"Publish release"**

### 2. Add Topics (Tags)

1. Go to repository main page
2. Click the gear icon next to "About"
3. Add topics:
   - `php`
   - `mysql`
   - `photography`
   - `cms`
   - `exif`
   - `wildlife`
   - `gallery`
   - `image-processing`
   - `nature-photography`
4. Save changes

### 3. Update Repository Description

In the "About" section:
- **Description**: Professional wildlife photography gallery CMS
- **Website**: (Add if you have a demo site)

### 4. Enable Issues (Optional)

Settings → Features → Check "Issues"

### 5. Add Repository Image (Optional)

Settings → General → Social preview → Upload an image

## Troubleshooting

### "Permission denied" Error

**Solution**: Use Personal Access Token instead of password

### "Repository already exists" Error

**Solution**: 
```bash
git remote remove origin
git remote add origin https://github.com/AndyGuppy/ag-photography-gallery.git
git push -u origin main
```

### ".env file committed" Error

**Solution**:
```bash
# Remove from git
git rm --cached .env
git commit -m "Remove .env file"
git push
```

### Large Files Error

**Solution**: Check uploads/ directory is empty
```bash
# Remove uploads from git if needed
git rm -r --cached uploads/media/*
git commit -m "Remove uploaded media files"
git push
```

## Updating Repository Later

After making changes:

```bash
# Check what changed
git status

# Add changes
git add .

# Commit with message
git commit -m "Description of changes"

# Push to GitHub
git push
```

## Repository URL

Once created, your repository will be at:
**https://github.com/AndyGuppy/ag-photography-gallery**

## Clone URL for Others

Others can clone with:
```bash
git clone https://github.com/AndyGuppy/ag-photography-gallery.git
```

## Need Help?

If you encounter any issues:
1. Check the error message carefully
2. Verify git is installed: `git --version`
3. Verify you're in the correct directory
4. Check GitHub status: https://www.githubstatus.com/

---

**Ready to push? Run `push-to-github.bat` or follow the manual steps above!**
