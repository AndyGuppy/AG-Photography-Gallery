# Android Development Quick Reference

## Access Container

```bash
docker exec -it dev-android bash
```

## Essential Commands

### Gradle
```bash
./gradlew assembleDebug      # Build debug APK
./gradlew assembleRelease    # Build release APK
./gradlew clean              # Clean build
./gradlew tasks              # List all tasks
```

### ADB
```bash
adb devices                  # List connected devices
adb install app.apk          # Install APK
adb uninstall com.app.id     # Uninstall app
adb logcat                   # View logs
adb shell                    # Access device shell
```

### SDK Manager
```bash
sdkmanager --list            # List available packages
sdkmanager --list_installed  # List installed packages
sdkmanager "platforms;android-34"  # Install package
```

## Project Structure

```
MyAndroidApp/
├── app/
│   ├── src/
│   │   └── main/
│   │       ├── java/com/example/app/
│   │       │   └── MainActivity.kt
│   │       ├── res/
│   │       │   ├── layout/
│   │       │   │   └── activity_main.xml
│   │       │   └── values/
│   │       │       └── strings.xml
│   │       └── AndroidManifest.xml
│   └── build.gradle
├── build.gradle
└── settings.gradle
```

## Connect to Backend Services

```kotlin
// PHP Backend
val url = "http://php:80/api/endpoint"

// Python Backend
val url = "http://python:5000/api/endpoint"

// Ruby Backend
val url = "http://ruby:3000/api/endpoint"

// MySQL Database
val url = "jdbc:mysql://mysql:3306/dev_database"

// PostgreSQL Database
val url = "jdbc:postgresql://postgres:5432/dev_database"
```

## Common Dependencies

```gradle
dependencies {
    // Core
    implementation 'androidx.core:core-ktx:1.12.0'
    implementation 'androidx.appcompat:appcompat:1.6.1'
    
    // UI
    implementation 'com.google.android.material:material:1.11.0'
    implementation 'androidx.constraintlayout:constraintlayout:2.1.4'
    
    // Networking
    implementation 'com.squareup.retrofit2:retrofit:2.9.0'
    implementation 'com.squareup.retrofit2:converter-gson:2.9.0'
    implementation 'com.squareup.okhttp3:okhttp:4.12.0'
    
    // Coroutines
    implementation 'org.jetbrains.kotlinx:kotlinx-coroutines-android:1.7.3'
    
    // ViewModel & LiveData
    implementation 'androidx.lifecycle:lifecycle-viewmodel-ktx:2.7.0'
    implementation 'androidx.lifecycle:lifecycle-livedata-ktx:2.7.0'
    
    // Room Database
    implementation 'androidx.room:room-runtime:2.6.1'
    kapt 'androidx.room:room-compiler:2.6.1'
    
    // Image Loading
    implementation 'com.github.bumptech.glide:glide:4.16.0'
}
```

## Environment Variables

```bash
ANDROID_HOME=/opt/android-sdk
ANDROID_SDK_ROOT=/opt/android-sdk
JAVA_HOME=/usr/lib/jvm/java-17-openjdk-amd64
```

## Troubleshooting

### Build fails
```bash
./gradlew clean build --refresh-dependencies
```

### ADB not working
```bash
adb kill-server
adb start-server
```

### Out of memory
Edit `gradle.properties`:
```properties
org.gradle.jvmargs=-Xmx2048m
```

## File Locations

- **APK Output**: `app/build/outputs/apk/debug/app-debug.apk`
- **Gradle Cache**: `/root/.gradle` (persisted in Docker volume)
- **Android SDK**: `/opt/android-sdk` (persisted in Docker volume)
- **Your Projects**: `/workspace` (synced with `projects/android/`)

## Quick Tips

1. First build is slow (downloads dependencies)
2. Use physical device instead of emulator
3. Connect to other services using container names
4. Gradle cache persists between container restarts
5. Enable USB debugging on your Android device
