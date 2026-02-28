# Android Development

Develop Android applications using Java and Kotlin with full Android SDK support.

## Features

- Android SDK 34 (Android 14) and 33 (Android 13)
- Build Tools 34.0.0 and 33.0.2
- Gradle 8.5
- Kotlin 1.9.22
- Java 17 (OpenJDK)
- ADB (Android Debug Bridge)
- Platform tools

## Getting Started

### 1. Access the Android Container

```bash
# Enter the container
docker exec -it dev-android bash
```

### 2. Create a New Android Project

```bash
# Inside the container
cd /workspace

# Create project directory
mkdir MyAndroidApp
cd MyAndroidApp

# Initialize Gradle project
gradle init --type java-application
```

### 3. Build an Android App

```bash
# Build the project
./gradlew build

# Build APK
./gradlew assembleDebug

# Install on device/emulator
adb install app/build/outputs/apk/debug/app-debug.apk
```

## Project Structure

```
projects/android/
├── MyApp1/              # Your first Android project
│   ├── app/
│   │   ├── src/
│   │   │   ├── main/
│   │   │   │   ├── java/
│   │   │   │   ├── kotlin/
│   │   │   │   ├── res/
│   │   │   │   └── AndroidManifest.xml
│   │   └── build.gradle
│   ├── gradle/
│   ├── build.gradle
│   └── settings.gradle
└── MyApp2/              # Your second Android project
```

## Example: Simple Android App

### build.gradle (Project level)

```gradle
buildscript {
    ext.kotlin_version = '1.9.22'
    repositories {
        google()
        mavenCentral()
    }
    dependencies {
        classpath 'com.android.tools.build:gradle:8.2.0'
        classpath "org.jetbrains.kotlin:kotlin-gradle-plugin:$kotlin_version"
    }
}

allprojects {
    repositories {
        google()
        mavenCentral()
    }
}
```

### build.gradle (App level)

```gradle
plugins {
    id 'com.android.application'
    id 'kotlin-android'
}

android {
    namespace 'com.example.myapp'
    compileSdk 34

    defaultConfig {
        applicationId "com.example.myapp"
        minSdk 24
        targetSdk 34
        versionCode 1
        versionName "1.0"
    }

    buildTypes {
        release {
            minifyEnabled false
            proguardFiles getDefaultProguardFile('proguard-android-optimize.txt'), 'proguard-rules.pro'
        }
    }

    compileOptions {
        sourceCompatibility JavaVersion.VERSION_17
        targetCompatibility JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = '17'
    }
}

dependencies {
    implementation 'androidx.core:core-ktx:1.12.0'
    implementation 'androidx.appcompat:appcompat:1.6.1'
    implementation 'com.google.android.material:material:1.11.0'
    implementation 'androidx.constraintlayout:constraintlayout:2.1.4'
}
```

### MainActivity.kt

```kotlin
package com.example.myapp

import android.os.Bundle
import androidx.appcompat.app.AppCompatActivity
import android.widget.TextView

class MainActivity : AppCompatActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)
        
        val textView = findViewById<TextView>(R.id.textView)
        textView.text = "Hello from Android Development Sandbox!"
    }
}
```

### activity_main.xml

```xml
<?xml version="1.0" encoding="utf-8"?>
<androidx.constraintlayout.widget.ConstraintLayout 
    xmlns:android="http://schemas.android.com/apk/res/android"
    xmlns:app="http://schemas.android.com/apk/res-auto"
    android:layout_width="match_parent"
    android:layout_height="match_parent">

    <TextView
        android:id="@+id/textView"
        android:layout_width="wrap_content"
        android:layout_height="wrap_content"
        android:text="Hello World!"
        android:textSize="24sp"
        app:layout_constraintBottom_toBottomOf="parent"
        app:layout_constraintEnd_toEndOf="parent"
        app:layout_constraintStart_toStartOf="parent"
        app:layout_constraintTop_toTopOf="parent" />

</androidx.constraintlayout.widget.ConstraintLayout>
```

## Common Commands

### Gradle Commands

```bash
# Build project
./gradlew build

# Clean build
./gradlew clean

# Build debug APK
./gradlew assembleDebug

# Build release APK
./gradlew assembleRelease

# Run tests
./gradlew test

# List all tasks
./gradlew tasks
```

### ADB Commands

```bash
# List connected devices
adb devices

# Install APK
adb install path/to/app.apk

# Uninstall app
adb uninstall com.example.myapp

# View logs
adb logcat

# Clear logs
adb logcat -c

# Push file to device
adb push local_file /sdcard/

# Pull file from device
adb pull /sdcard/file local_destination
```

### SDK Manager Commands

```bash
# List installed packages
sdkmanager --list

# Install package
sdkmanager "platforms;android-34"

# Update all packages
sdkmanager --update
```

## Environment Variables

The following are pre-configured:

```bash
ANDROID_HOME=/opt/android-sdk
ANDROID_SDK_ROOT=/opt/android-sdk
JAVA_HOME=/usr/lib/jvm/java-17-openjdk-amd64
```

## Connecting Physical Device

### Windows Host

1. Enable USB debugging on your Android device
2. Connect device via USB
3. In Docker Desktop, go to Settings > Resources > WSL Integration
4. Enable integration for your WSL distribution
5. In WSL terminal:
   ```bash
   adb devices
   ```

### Linux Host

1. Enable USB debugging on device
2. Connect via USB
3. Add udev rules:
   ```bash
   sudo nano /etc/udev/rules.d/51-android.rules
   # Add: SUBSYSTEM=="usb", ATTR{idVendor}=="xxxx", MODE="0666", GROUP="plugdev"
   sudo udevadm control --reload-rules
   ```
4. Run: `adb devices`

## Using Android Emulator

```bash
# Create AVD (Android Virtual Device)
avdmanager create avd -n test_device -k "system-images;android-34;google_apis;x86_64"

# List AVDs
avdmanager list avd

# Start emulator
emulator -avd test_device -no-window -no-audio
```

Note: Emulator requires hardware acceleration which may not work in Docker. Physical device or host-based emulator recommended.

## Database Integration

### SQLite (Built-in)

```kotlin
class DatabaseHelper(context: Context) : SQLiteOpenHelper(context, "mydb.db", null, 1) {
    override fun onCreate(db: SQLiteDatabase) {
        db.execSQL("CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT)")
    }
    
    override fun onUpgrade(db: SQLiteDatabase, oldVersion: Int, newVersion: Int) {
        db.execSQL("DROP TABLE IF EXISTS users")
        onCreate(db)
    }
}
```

### Room (Recommended)

```gradle
dependencies {
    implementation "androidx.room:room-runtime:2.6.1"
    kapt "androidx.room:room-compiler:2.6.1"
}
```

### Remote Database

Connect to MySQL or PostgreSQL in the sandbox:

```kotlin
// MySQL connection (using JDBC)
val url = "jdbc:mysql://mysql:3306/dev_database"
val connection = DriverManager.getConnection(url, "dev_user", "password")

// PostgreSQL connection
val url = "jdbc:postgresql://postgres:5432/dev_database"
val connection = DriverManager.getConnection(url, "dev_user", "password")
```

## Networking with Other Services

Your Android app can connect to other sandbox services:

```kotlin
// Connect to PHP backend
val url = "http://php:80/api/endpoint"

// Connect to Python backend
val url = "http://python:5000/api/endpoint"

// Connect to Ruby backend
val url = "http://ruby:3000/api/endpoint"
```

## Tips

1. **Gradle Daemon**: First build will be slow as Gradle downloads dependencies
2. **Build Cache**: Gradle cache is persisted in Docker volume
3. **SDK Updates**: Run `sdkmanager --update` periodically
4. **Memory**: Android builds are memory-intensive, ensure Docker has 4GB+ RAM
5. **Physical Device**: Easier than emulator in Docker environment

## Troubleshooting

### Gradle build fails

```bash
# Clean and rebuild
./gradlew clean build --refresh-dependencies
```

### ADB not finding device

```bash
# Restart ADB server
adb kill-server
adb start-server
adb devices
```

### Out of memory

```bash
# Increase Gradle memory in gradle.properties
org.gradle.jvmargs=-Xmx2048m -XX:MaxPermSize=512m
```

## Learning Resources

- [Android Developer Guide](https://developer.android.com/guide)
- [Kotlin Documentation](https://kotlinlang.org/docs/home.html)
- [Gradle User Manual](https://docs.gradle.org/current/userguide/userguide.html)
- [Android Jetpack](https://developer.android.com/jetpack)

## Security Note

When connecting to databases or APIs:
- Use environment variables for credentials
- Never hardcode API keys or passwords
- Use HTTPS for production APIs
- Implement proper authentication

## Example: Full-Stack Android App

```kotlin
// Retrofit API interface
interface ApiService {
    @GET("users")
    suspend fun getUsers(): List<User>
    
    @POST("users")
    suspend fun createUser(@Body user: User): User
}

// ViewModel
class UserViewModel : ViewModel() {
    private val api = RetrofitClient.create()
    
    fun loadUsers() = viewModelScope.launch {
        val users = api.getUsers()
        // Update UI
    }
}
```

Connect to your PHP/Python/Ruby backend running in the sandbox!
