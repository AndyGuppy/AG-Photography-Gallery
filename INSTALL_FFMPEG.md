# Installing FFmpeg on Windows

FFmpeg is required for video upload functionality in the Image Gallery CMS.

## Quick Installation Steps

### Option 1: Using Chocolatey (Recommended)
If you have Chocolatey package manager installed:
```bash
choco install ffmpeg
```

### Option 2: Manual Installation

1. **Download FFmpeg**
   - Go to https://www.gyan.dev/ffmpeg/builds/
   - Download "ffmpeg-release-essentials.zip"

2. **Extract Files**
   - Extract the ZIP file to `C:\ffmpeg`
   - You should have `C:\ffmpeg\bin\ffmpeg.exe`

3. **Add to PATH**
   - Open System Properties (Win + Pause/Break)
   - Click "Advanced system settings"
   - Click "Environment Variables"
   - Under "System variables", find "Path" and click "Edit"
   - Click "New" and add: `C:\ffmpeg\bin`
   - Click "OK" on all dialogs

4. **Verify Installation**
   Open a new Command Prompt and run:
   ```bash
   ffmpeg -version
   ```
   You should see FFmpeg version information.

5. **Restart Apache**
   - Restart your XAMPP Apache server for it to recognize the new PATH

## Testing Video Upload

After installing FFmpeg:
1. Restart Apache in XAMPP
2. Go to the admin upload page
3. Try uploading an MP4 video

## Supported Video Formats

With FFmpeg installed, you can upload:
- MP4 (H.264)
- MOV (QuickTime)
- AVI
- WebM

## Video Limitations

- Maximum duration: 60 seconds
- Maximum file size: 100 MB
- Videos will be optimized for web playback
- Thumbnails will be automatically generated
