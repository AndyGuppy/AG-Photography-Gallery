# 🚀 START HERE - Development Sandbox

Welcome to your multi-language development environment!

## What Is This?

A complete Docker-based development sandbox supporting:
- **PHP** (Laravel, WordPress, custom apps)
- **Python** (Flask, Django)
- **Ruby** (Rails, Sinatra)
- **React** (Frontend framework)
- **Angular** (Frontend framework)
- **Android** (Java & Kotlin mobile apps)
- **MySQL** + **PostgreSQL** databases
- **phpMyAdmin** + **pgAdmin** web interfaces

All configured, secured, and ready to use!

## Quick Start (3 Steps)

### 1️⃣ Configure (2 minutes)

```bash
# Copy the template
copy .env.example .env

# Edit .env with a text editor
# Change all passwords to secure values
```

### 2️⃣ Start (1 minute)

```bash
# Windows
start.bat

# Linux/Mac
chmod +x start.sh
./start.sh
```

### 3️⃣ Test (30 seconds)

Open in browser: http://localhost:8080

You should see the PHP welcome page!

## All Services

| What | Where | Purpose |
|------|-------|---------|
| PHP | http://localhost:8080 | Backend development |
| Python | http://localhost:5000 | Backend development |
| Ruby | http://localhost:3000 | Backend development |
| React | http://localhost:3001 | Frontend development |
| Angular | http://localhost:4200 | Frontend development |
| Android | Container access | Mobile app development |
| phpMyAdmin | http://localhost:8081 | MySQL management |
| pgAdmin | http://localhost:8082 | PostgreSQL management |

## Where to Put Your Code

```
dev-sandbox/
  projects/
    php/       ← Your PHP files here
    python/    ← Your Python files here
    ruby/      ← Your Ruby files here
    react/     ← Your React apps here
    angular/   ← Your Angular apps here
    android/   ← Your Android projects here
```

Files sync automatically - just save and refresh!

## Documentation

Choose your path:

### 🏃 I want to start immediately
→ Read **[QUICK_START.md](QUICK_START.md)** (5 minutes)

### 📚 I want complete information
→ Read **[README.md](README.md)** (15 minutes)

### 🔒 I'm committing to GitHub
→ Read **[SECURITY.md](SECURITY.md)** (10 minutes) - IMPORTANT!

### 💻 I want code examples
→ Read **[USAGE_EXAMPLES.md](USAGE_EXAMPLES.md)** (20 minutes)

### 🎨 I prefer visual guides
→ Read **[VISUAL_GUIDE.md](VISUAL_GUIDE.md)** (10 minutes)

### 📋 I want everything indexed
→ Read **[INDEX.md](INDEX.md)** (2 minutes)

## Common Tasks

### Start Everything
```bash
start.bat          # Windows
./start.sh         # Linux/Mac
```

### Stop Everything
```bash
stop.bat           # Windows
./stop.sh          # Linux/Mac
```

### View Logs
```bash
docker-compose logs -f
```

### Access Container
```bash
docker exec -it dev-php bash      # PHP
docker exec -it dev-python bash   # Python
docker exec -it dev-ruby bash     # Ruby
docker exec -it dev-node bash     # Node.js
docker exec -it dev-android bash  # Android
```

### Check Status
```bash
docker-compose ps
```

## Security Checklist

Before committing to GitHub:

- [ ] `.env` file is in `.gitignore` ✓ (already done)
- [ ] No passwords in your code files
- [ ] Using environment variables: `getenv()`, `os.getenv()`, `ENV[]`
- [ ] Checked with: `git status` (should NOT show .env)
- [ ] Reviewed changes: `git diff`

**Read SECURITY.md for complete guidelines!**

## Need Help?

### Something not working?

1. Check Docker is running
2. Check ports are available (3000-5000, 8080-8082)
3. Wait 30 seconds for databases to initialize
4. View logs: `docker-compose logs`

### Common Issues

**"Port already in use"**
- Stop other services using those ports
- Or change ports in docker-compose.yml

**"Cannot connect to database"**
- Wait 30 seconds for initialization
- Check .env file has correct credentials

**".env file not found"**
- Copy .env.example to .env first

### Still stuck?

1. Check **[README.md](README.md)** troubleshooting section
2. View container logs: `docker-compose logs [service]`
3. Reset everything: `docker-compose down -v` then start again

## What's Included

### ✅ Pre-configured Services
- All languages and databases ready to use
- Hot-reload for instant changes
- Persistent data storage
- Network connectivity between services

### ✅ Example Code
- PHP database connection example
- Python Flask app example
- Ruby Sinatra app example
- README guides for React and Angular

### ✅ Security Features
- Environment variable configuration
- .gitignore for sensitive files
- No hardcoded credentials
- GitHub-safe setup

### ✅ Complete Documentation
- Quick start guide
- Full README
- Security guidelines
- Usage examples
- Visual guides

### ✅ Helper Scripts
- Start/stop scripts for Windows and Linux/Mac
- Setup verification script
- Automated container management

## Your First Project

### Option 1: Modify Examples

1. Edit `projects/php/index.php`
2. Save file
3. Refresh http://localhost:8080
4. See your changes!

### Option 2: Create New Project

**PHP:**
```bash
# Create new file
echo "<?php echo 'Hello World'; ?>" > projects/php/hello.php

# Visit
http://localhost:8080/hello.php
```

**Python:**
```bash
# Enter container
docker exec -it dev-python bash

# Run your app
cd /app
python your_app.py
```

**React:**
```bash
# Enter container
docker exec -it dev-node bash

# Create app
cd /app/react
npx create-react-app my-app
cd my-app
npm start
```

## Environment Variables

Your code should use environment variables:

**PHP:**
```php
$password = getenv('MYSQL_PASSWORD');
```

**Python:**
```python
import os
password = os.getenv('MYSQL_PASSWORD')
```

**Ruby:**
```ruby
password = ENV['MYSQL_PASSWORD']
```

**Node.js:**
```javascript
const password = process.env.MYSQL_PASSWORD;
```

**Never hardcode passwords!**

## Database Access

### From Your Code (Inside Containers)
- MySQL host: `mysql`
- PostgreSQL host: `postgres`

### From Your Computer (Database Tools)
- MySQL host: `localhost:3306`
- PostgreSQL host: `localhost:5432`

### Web Interfaces
- phpMyAdmin: http://localhost:8081
- pgAdmin: http://localhost:8082

## Project Structure

```
dev-sandbox/
├── docker/              # Docker configurations (don't edit)
├── projects/            # YOUR CODE GOES HERE
│   ├── php/
│   ├── python/
│   ├── ruby/
│   ├── react/
│   └── angular/
├── .env                 # Your passwords (NEVER COMMIT!)
├── .env.example         # Template (safe to commit)
├── docker-compose.yml   # Main config
├── START_HERE.md        # This file
└── [other docs]
```

## Next Steps

1. ✅ Configure .env file
2. ✅ Start containers: `start.bat` or `./start.sh`
3. ✅ Test: Open http://localhost:8080
4. ✅ Read SECURITY.md before using Git
5. ✅ Start coding in projects/ directory
6. ✅ Explore documentation as needed

## Tips

💡 **Files sync automatically** - Just save and refresh browser

💡 **Databases persist** - Your data survives container restarts

💡 **Use environment variables** - Never hardcode passwords

💡 **Read SECURITY.md** - Before committing to GitHub

💡 **Check logs** - `docker-compose logs -f` for debugging

💡 **One sandbox, all languages** - Switch between projects easily

## Author

**The Disabled Developer** (Andy Guppy)

- 40+ years birdwatching experience
- Dedicated father
- CodeClan graduate (2016-2017)
- Full-stack developer: PHP, Python, Ruby, JavaScript, React, Angular

**Connect:**
- LinkedIn: https://www.linkedin.com/in/andyguppy/
- Facebook: https://www.facebook.com/BigGuppy2/

---

## Ready? Let's Go! 🚀

```bash
# 1. Configure
copy .env.example .env
# Edit .env with your passwords

# 2. Start
start.bat

# 3. Code
# Edit files in projects/
# Refresh browser to see changes

# 4. Commit safely
# Read SECURITY.md first!
```

**Happy Coding!**
