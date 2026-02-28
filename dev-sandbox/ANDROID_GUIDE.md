# Android Development Quick Guide

## Overview

The Android container includes:
- Android SDK 34 (Android 14) and 33 (Android 13)
- Build Tools 34.0.0 and 33.0.2
- Gradle 8.5
- Kotlin 1.9.22
- Java 17 (OpenJDK)
- ADB (Android Debug Bridge)

## Quick Start

### 1. Access Container

```bash
docker exec -it dev-android bash
```

### 2. Verify Installation

```bash
# Check Java
java -version

# Check Kotlin
kotlinc -version

# Check Gradle
gradle --version

# Check Android SDK
sdkmanager --list_installed
```

### 3. Create Your First App

```bash
cd /workspace
mkdir MyFirstApp
cd MyFirstApp

# Create basic structure
mkdir -p app/src/main/{java/com/example/myfirstapp,res/layout,res/values}
```

### 4. Create build.gradle Files

**Project build.gradle:**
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

**App build.gradle:**
```gradle
plugins {
    id 'com.android.application'
    id 'kotlin-android'
}

android {
    namespace 'com.example.myfirstapp'
    compileSdk 34

    defaultConfig {
        applicationId "com.example.myfirstapp"
        minSdk 24
        targetSdk 34
        versionCode 1
        versionName "1.0"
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
}
```

### 5. Build APK

```bash
./gradlew assembleDebug
```

Your APK will be in: `app/build/outputs/apk/debug/app-debug.apk`

## Connecting to Backend Services

Your Android app can connect to other services in the sandbox:

### PHP Backend

```kotlin
val client = OkHttpClient()
val request = Request.Builder()
    .url("http://php:80/api/users")
    .build()

client.newCall(request).execute().use { response ->
    val data = response.body?.string()
}
```

### Python Backend

```kotlin
val retrofit = Retrofit.Builder()
    .baseUrl("http://python:5000/")
    .addConverterFactory(GsonConverterFactory.create())
    .build()
```

### Ruby Backend

```kotlin
val url = "http://ruby:3000/api/data"
// Make HTTP request
```

## Database Access

### SQLite (Local)

```kotlin
class DatabaseHelper(context: Context) : 
    SQLiteOpenHelper(context, "mydb.db", null, 1) {
    
    override fun onCreate(db: SQLiteDatabase) {
        db.execSQL("""
            CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                name TEXT,
                email TEXT
            )
        """)
    }
}
```

### MySQL (Remote)

```kotlin
// Add dependency: implementation 'mysql:mysql-connector-java:8.0.33'

val connection = DriverManager.getConnection(
    "jdbc:mysql://mysql:3306/dev_database",
    "dev_user",
    "password"
)
```

### PostgreSQL (Remote)

```kotlin
// Add dependency: implementation 'org.postgresql:postgresql:42.7.1'

val connection = DriverManager.getConnection(
    "jdbc:postgresql://postgres:5432/dev_database",
    "dev_user",
    "password"
)
```

## Common Gradle Commands

```bash
# Build debug APK
./gradlew assembleDebug

# Build release APK
./gradlew assembleRelease

# Clean build
./gradlew clean

# Run tests
./gradlew test

# List all tasks
./gradlew tasks

# Build with logs
./gradlew assembleDebug --info
```

## ADB Commands

```bash
# List devices
adb devices

# Install APK
adb install app/build/outputs/apk/debug/app-debug.apk

# Uninstall app
adb uninstall com.example.myfirstapp

# View logs
adb logcat

# Clear logs
adb logcat -c

# Filter logs by tag
adb logcat -s MyTag

# Push file to device
adb push local_file.txt /sdcard/

# Pull file from device
adb pull /sdcard/file.txt ./

# Take screenshot
adb shell screencap /sdcard/screen.png
adb pull /sdcard/screen.png

# Record screen
adb shell screenrecord /sdcard/demo.mp4
```

## Kotlin Examples

### Basic Activity

```kotlin
package com.example.myfirstapp

import android.os.Bundle
import androidx.appcompat.app.AppCompatActivity
import android.widget.TextView

class MainActivity : AppCompatActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)
        
        val textView = findViewById<TextView>(R.id.textView)
        textView.text = "Hello from Android!"
    }
}
```

### Network Request (Retrofit)

```kotlin
// build.gradle
dependencies {
    implementation 'com.squareup.retrofit2:retrofit:2.9.0'
    implementation 'com.squareup.retrofit2:converter-gson:2.9.0'
}

// API Interface
interface ApiService {
    @GET("users")
    suspend fun getUsers(): List<User>
}

// Usage
val retrofit = Retrofit.Builder()
    .baseUrl("http://php:80/api/")
    .addConverterFactory(GsonConverterFactory.create())
    .build()

val api = retrofit.create(ApiService::class.java)
```

### ViewModel with Coroutines

```kotlin
class UserViewModel : ViewModel() {
    private val _users = MutableLiveData<List<User>>()
    val users: LiveData<List<User>> = _users
    
    fun loadUsers() {
        viewModelScope.launch {
            try {
                val result = api.getUsers()
                _users.value = result
            } catch (e: Exception) {
                // Handle error
            }
        }
    }
}
```

## Java Examples

### Basic Activity

```java
package com.example.myfirstapp;

import android.os.Bundle;
import androidx.appcompat.app.AppCompatActivity;
import android.widget.TextView;

public class MainActivity extends AppCompatActivity {
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);
        
        TextView textView = findViewById(R.id.textView);
        textView.setText("Hello from Android!");
    }
}
```

## Troubleshooting

### Gradle Build Fails

```bash
# Clean and rebuild
./gradlew clean build --refresh-dependencies

# Clear Gradle cache
rm -rf ~/.gradle/caches/
```

### Out of Memory

Edit `gradle.properties`:
```properties
org.gradle.jvmargs=-Xmx2048m -XX:MaxPermSize=512m
org.gradle.daemon=true
org.gradle.parallel=true
```

### ADB Not Finding Device

```bash
# Restart ADB
adb kill-server
adb start-server
adb devices
```

### SDK License Issues

```bash
yes | sdkmanager --licenses
```

## Tips

1. **First Build**: Will be slow as Gradle downloads dependencies
2. **Gradle Cache**: Persisted in Docker volume for faster subsequent builds
3. **Physical Device**: Easier than emulator in Docker
4. **Memory**: Ensure Docker has at least 4GB RAM
5. **Network**: Use service names (php, python, ruby) not localhost

## Full-Stack Example

### Android App → PHP Backend → MySQL

**Android (Kotlin):**
```kotlin
interface ApiService {
    @GET("api/photos")
    suspend fun getPhotos(): List<Photo>
}

val retrofit = Retrofit.Builder()
    .baseUrl("http://php:80/")
    .addConverterFactory(GsonConverterFactory.create())
    .build()
```

**PHP Backend:**
```php
<?php
header('Content-Type: application/json');

$pdo = new PDO(
    "mysql:host=mysql;dbname=dev_database",
    getenv('MYSQL_USER'),
    getenv('MYSQL_PASSWORD')
);

$stmt = $pdo->query("SELECT * FROM photos");
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
```

## Resources

- [Android Developer Guide](https://developer.android.com/)
- [Kotlin Documentation](https://kotlinlang.org/docs/)
- [Gradle User Manual](https://docs.gradle.org/)
- [Android Jetpack](https://developer.android.com/jetpack)

## Security

- Use environment variables for API keys
- Never hardcode credentials
- Use HTTPS in production
- Implement proper authentication
- Validate all user input

## Next Steps

1. Read `projects/android/README.md` for detailed guide
2. Explore example project in `projects/android/HelloWorld/`
3. Connect your Android device via USB
4. Build and test your first app
5. Integrate with PHP/Python/Ruby backends
