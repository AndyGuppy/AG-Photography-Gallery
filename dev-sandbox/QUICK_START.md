# Quick Start Guide

## 5-Minute Setup

### Step 1: Configure Environment (2 minutes)

```bash
# Copy the template
copy .env.example .env

# Edit .env and change these values:
MYSQL_ROOT_PASSWORD=YourSecurePassword123
MYSQL_PASSWORD=YourSecurePassword123
POSTGRES_PASSWORD=YourSecurePassword123
PGADMIN_PASSWORD=YourSecurePassword123
```

### Step 2: Start Containers (2 minutes)

**Windows:**
```cmd
start.bat
```

**Linux/Mac:**
```bash
chmod +x start.sh
./start.sh
```

### Step 3: Test Services (1 minute)

Open these URLs in your browser:
- PHP: http://localhost:8080
- Python: http://localhost:5000
- Ruby: http://localhost:3000
- Android: `docker exec -it dev-android bash`
- phpMyAdmin: http://localhost:8081
- pgAdmin: http://localhost:8082

## Your First Project

### PHP Example

1. Create file: `projects/php/hello.php`
```php
<?php
echo "Hello from PHP!";
```

2. Visit: http://localhost:8080/hello.php

### Python Example

1. Enter container:
```bash
docker exec -it dev-python bash
```

2. Run Flask:
```bash
cd /app
python app.py
```

3. Visit: http://localhost:5000

### React Example

1. Enter container:
```bash
docker exec -it dev-node bash
```

2. Create app:
```bash
cd /app/react
npx create-react-app my-app
cd my-app
npm start
```

3. Visit: http://localhost:3001

## Common Issues

### "Port already in use"
Stop other services using ports 3000-5000, 8080-8082

### "Cannot connect to database"
Wait 30 seconds for databases to initialize on first run

### ".env file not found"
Copy .env.example to .env first

## Next Steps

- Read full README.md for detailed documentation
- Check SECURITY.md before committing to GitHub
- Explore example files in projects/ directories

## Stop Everything

```bash
# Windows
stop.bat

# Linux/Mac
./stop.sh
```
