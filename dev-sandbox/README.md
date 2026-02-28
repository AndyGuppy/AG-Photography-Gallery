# Multi-Language Development Sandbox

A comprehensive Docker-based development environment supporting PHP, Python, Ruby, React, and Angular with MySQL and PostgreSQL databases.

## Features

- **PHP 8.2** with Apache and Composer
- **Python 3.11** with Flask and common packages
- **Ruby 3.2** with Rails and Sinatra
- **Node.js 20** with React and Angular CLI
- **Android SDK 34** with Java 17, Kotlin, and Gradle
- **MySQL 8.0** with phpMyAdmin
- **PostgreSQL 15** with pgAdmin
- Isolated project directories for each language
- Hot-reload support for all frameworks
- Pre-configured with common development tools

## Prerequisites

- Docker Desktop installed and running
- Git (for version control)
- At least 4GB RAM available for Docker
- Ports 3000-5000, 8080-8082 available

## Quick Start

### 1. Initial Setup

```bash
# Copy environment template
cp .env.example .env

# Edit .env with your passwords (IMPORTANT!)
# Use a text editor to set secure passwords
```

### 2. Start the Sandbox

**Windows:**
```cmd
start.bat
```

**Linux/Mac:**
```bash
chmod +x start.sh stop.sh
./start.sh
```

### 3. Access Services

- **PHP**: http://localhost:8080
- **Python**: http://localhost:5000
- **Ruby**: http://localhost:3000
- **React**: http://localhost:3001
- **Angular**: http://localhost:4200
- **Android**: Container access via `docker exec -it dev-android bash`
- **phpMyAdmin**: http://localhost:8081
- **pgAdmin**: http://localhost:8082

## Project Structure

```
dev-sandbox/
├── docker/                 # Docker configuration files
│   ├── php/
│   ├── python/
│   ├── ruby/
│   ├── node/
│   └── mysql/
├── projects/              # Your project files
│   ├── php/              # PHP projects here
│   ├── python/           # Python projects here
│   ├── ruby/             # Ruby projects here
│   ├── react/            # React projects here
│   └── angular/          # Angular projects here
├── docker-compose.yml    # Main Docker configuration
├── .env                  # Your credentials (DO NOT COMMIT!)
├── .env.example          # Template for credentials
└── README.md            # This file
```

## Working with Each Language

### PHP Development

```bash
# Enter PHP container
docker exec -it dev-php bash

# Inside container
cd /var/www/html
composer install
php artisan serve  # For Laravel
```

Your PHP files in `projects/php/` are automatically served at http://localhost:8080

### Python Development

```bash
# Enter Python container
docker exec -it dev-python bash

# Inside container
cd /app
pip install -r requirements.txt
flask run --host=0.0.0.0
```

### Ruby Development

```bash
# Enter Ruby container
docker exec -it dev-ruby bash

# Inside container
cd /app
bundle install
rails server -b 0.0.0.0  # For Rails
# or
ruby app.rb -o 0.0.0.0   # For Sinatra
```

### React Development

```bash
# Enter Node container
docker exec -it dev-node bash

# Inside container
cd /app/react
npx create-react-app my-app
cd my-app
npm start
```

### Angular Development

```bash
# Enter Node container
docker exec -it dev-node bash

# Inside container
cd /app/angular
ng new my-app
cd my-app
ng serve --host 0.0.0.0
```

### Android Development

```bash
# Enter Android container
docker exec -it dev-android bash

# Inside container
cd /workspace

# Create new Android project
mkdir MyAndroidApp
cd MyAndroidApp

# Initialize Gradle project
gradle init --type java-application

# Build APK
./gradlew assembleDebug

# Connect device and install
adb devices
adb install app/build/outputs/apk/debug/app-debug.apk
```

## Database Access

### MySQL

- **Host**: localhost (from host machine) or `mysql` (from containers)
- **Port**: 3306
- **User**: Set in .env file
- **Password**: Set in .env file
- **phpMyAdmin**: http://localhost:8081

### PostgreSQL

- **Host**: localhost (from host machine) or `postgres` (from containers)
- **Port**: 5432
- **User**: Set in .env file
- **Password**: Set in .env file
- **pgAdmin**: http://localhost:8082

## Common Commands

### Container Management

```bash
# Start all containers
docker-compose up -d

# Stop all containers
docker-compose down

# View logs
docker-compose logs -f

# View logs for specific service
docker-compose logs -f php

# Restart a service
docker-compose restart php

# Rebuild containers (after Dockerfile changes)
docker-compose up -d --build
```

### Accessing Containers

```bash
# PHP
docker exec -it dev-php bash

# Python
docker exec -it dev-python bash

# Ruby
docker exec -it dev-ruby bash

# Node
docker exec -it dev-node bash

# Android
docker exec -it dev-android bash

# MySQL
docker exec -it dev-mysql mysql -u root -p

# PostgreSQL
docker exec -it dev-postgres psql -U dev_user -d dev_database
```

## Security Best Practices for GitHub

### NEVER Commit These Files:
- `.env` (contains passwords)
- Database data directories
- `node_modules/`
- `vendor/` (PHP)
- `venv/` or `env/` (Python)

### Before Committing:

1. **Check .gitignore is working:**
   ```bash
   git status
   # Ensure .env is NOT listed
   ```

2. **Use .env.example for templates:**
   - Keep `.env.example` with placeholder values
   - Never put real passwords in `.env.example`

3. **Review changes before commit:**
   ```bash
   git diff
   # Check no passwords are visible
   ```

4. **Use environment variables in code:**
   ```php
   // PHP
   $password = getenv('MYSQL_PASSWORD');
   ```
   ```python
   # Python
   import os
   password = os.getenv('MYSQL_PASSWORD')
   ```
   ```ruby
   # Ruby
   password = ENV['MYSQL_PASSWORD']
   ```
   ```javascript
   // Node.js
   const password = process.env.MYSQL_PASSWORD;
   ```

## Troubleshooting

### Containers won't start
```bash
# Check Docker is running
docker ps

# Check port conflicts
netstat -ano | findstr "8080"  # Windows
lsof -i :8080                  # Linux/Mac

# View detailed logs
docker-compose logs
```

### Permission issues (Linux/Mac)
```bash
# Fix permissions
sudo chown -R $USER:$USER projects/
```

### Database connection issues
- Ensure containers are running: `docker ps`
- Check .env file has correct credentials
- Use container name as host (e.g., `mysql`, `postgres`) from other containers
- Use `localhost` from host machine

### Reset everything
```bash
# Stop and remove all containers, volumes
docker-compose down -v

# Start fresh
docker-compose up -d
```

## Customization

### Adding PHP Extensions

Edit `docker/php/Dockerfile`:
```dockerfile
RUN docker-php-ext-install your_extension
```

### Adding Python Packages

Edit `docker/python/Dockerfile`:
```dockerfile
RUN pip install your_package
```

### Adding Ruby Gems

Edit `docker/ruby/Dockerfile`:
```dockerfile
RUN gem install your_gem
```

### Adding Node Packages

Edit `docker/node/Dockerfile`:
```dockerfile
RUN npm install -g your_package
```

## Tips

1. **Keep projects organized**: Use separate folders for each project
2. **Use version control**: Initialize git in each project folder
3. **Regular backups**: Database volumes persist, but backup important data
4. **Update regularly**: Pull latest images periodically
5. **Resource monitoring**: Check Docker Desktop for resource usage

## Support

For issues or questions:
- Check Docker logs: `docker-compose logs`
- Verify .env configuration
- Ensure Docker Desktop has enough resources
- Check firewall isn't blocking ports

## Author

Created by **The Disabled Developer** (Andy Guppy)
- LinkedIn: https://www.linkedin.com/in/andyguppy/
- Facebook: https://www.facebook.com/BigGuppy2/

## License

Free to use for personal and commercial projects.
