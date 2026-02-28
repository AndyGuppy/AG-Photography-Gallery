# Manual Move Instructions

If the automated scripts don't work, follow these manual steps:

## Step 1: Create Network Folder

```cmd
mkdir \\GuppyTV\Dev_Ops\dev-sandbox
```

## Step 2: Copy Files Manually

### Option A: Using Windows Explorer (Easiest)

1. Open File Explorer
2. Navigate to: `C:\Users\andre\Downloads\xampp\xampp\htdocs\AG_Phtography\dev-sandbox`
3. Press `Ctrl+A` to select all files
4. Press `Ctrl+C` to copy
5. Navigate to: `\\GuppyTV\Dev_Ops\`
6. Create folder: `dev-sandbox`
7. Open the folder
8. Press `Ctrl+V` to paste
9. Wait for copy to complete

### Option B: Using Command Line

```cmd
cd C:\Users\andre\Downloads\xampp\xampp\htdocs\AG_Phtography

xcopy dev-sandbox \\GuppyTV\Dev_Ops\dev-sandbox /E /I /H /Y
```

### Option C: Using Robocopy (Most Reliable)

```cmd
cd C:\Users\andre\Downloads\xampp\xampp\htdocs\AG_Phtography

robocopy dev-sandbox \\GuppyTV\Dev_Ops\dev-sandbox /E /COPYALL /R:3 /W:5
```

## Step 3: Verify Copy

```cmd
dir \\GuppyTV\Dev_Ops\dev-sandbox
```

You should see all the files and folders.

## Step 4: Test Access

```cmd
cd \\GuppyTV\Dev_Ops\dev-sandbox
dir
```

## Step 5: Setup .env File

```cmd
cd \\GuppyTV\Dev_Ops\dev-sandbox
copy .env.example .env
notepad .env
```

Edit the passwords in the .env file.

## Step 6: Test Docker

```cmd
cd \\GuppyTV\Dev_Ops\dev-sandbox
start.bat
```

## Troubleshooting

### "Access Denied"

Try mapping the network drive first:

```cmd
net use Z: \\GuppyTV\Dev_Ops /persistent:yes
```

Then copy to Z:\dev-sandbox instead.

### "Network Path Not Found"

1. Check GuppyTV computer is on
2. Check you can ping it:
   ```cmd
   ping GuppyTV
   ```
3. Check the share exists:
   ```cmd
   net view \\GuppyTV
   ```

### "Path Too Long"

Use shorter destination:

```cmd
net use Z: \\GuppyTV\Dev_Ops
robocopy dev-sandbox Z:\dev-sandbox /E /COPYALL
```

## Alternative: Map Drive First

This often works better:

```cmd
REM Map network drive
net use Z: \\GuppyTV\Dev_Ops /persistent:yes

REM Copy to mapped drive
cd C:\Users\andre\Downloads\xampp\xampp\htdocs\AG_Phtography
robocopy dev-sandbox Z:\dev-sandbox /E /COPYALL /R:3 /W:5

REM Access from mapped drive
cd Z:\dev-sandbox
start.bat
```

## Quick Copy Command

If you just want a simple command that works:

```cmd
xcopy "C:\Users\andre\Downloads\xampp\xampp\htdocs\AG_Phtography\dev-sandbox" "\\GuppyTV\Dev_Ops\dev-sandbox\" /E /I /H /Y
```

This will copy everything without prompts.
