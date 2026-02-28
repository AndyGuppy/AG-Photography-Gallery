# Visual Setup Guide

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────┐
│                    Your Computer (Host)                      │
│                                                              │
│  ┌────────────────────────────────────────────────────┐    │
│  │              Docker Environment                     │    │
│  │                                                     │    │
│  │  ┌──────────┐  ┌──────────┐  ┌──────────┐        │    │
│  │  │   PHP    │  │  Python  │  │   Ruby   │        │    │
│  │  │  :8080   │  │  :5000   │  │  :3000   │        │    │
│  │  └────┬─────┘  └────┬─────┘  └────┬─────┘        │    │
│  │       │             │             │               │    │
│  │  ┌────┴─────────────┴─────────────┴────┐         │    │
│  │  │         Network Bridge               │         │    │
│  │  └────┬─────────────┬─────────────┬────┘         │    │
│  │       │             │             │               │    │
│  │  ┌────┴─────┐  ┌───┴──────┐  ┌──┴──────┐        │    │
│  │  │  MySQL   │  │PostgreSQL│  │  Node   │        │    │
│  │  │  :3306   │  │  :5432   │  │:3001/4200│       │    │
│  │  └──────────┘  └──────────┘  └─────────┘        │    │
│  │                                                   │    │
│  └───────────────────────────────────────────────────┘    │
│                                                            │
│  Your Files: dev-sandbox/projects/                        │
│  ├── php/      ←→  PHP Container                          │
│  ├── python/   ←→  Python Container                       │
│  ├── ruby/     ←→  Ruby Container                         │
│  ├── react/    ←→  Node Container                         │
│  └── angular/  ←→  Node Container                         │
│                                                            │
└────────────────────────────────────────────────────────────┘
```

## Setup Flow

```
Step 1: Copy Environment Template
┌─────────────────────────────────┐
│  copy .env.example .env         │
│                                 │
│  Edit .env with passwords:      │
│  - MYSQL_PASSWORD=...           │
│  - POSTGRES_PASSWORD=...        │
│  - PGADMIN_PASSWORD=...         │
└─────────────────────────────────┘
                ↓
Step 2: Start Containers
┌─────────────────────────────────┐
│  Windows: start.bat             │
│  Linux/Mac: ./start.sh          │
│                                 │
│  Docker will:                   │
│  1. Build images                │
│  2. Create containers           │
│  3. Start services              │
│  4. Initialize databases        │
└─────────────────────────────────┘
                ↓
Step 3: Access Services
┌─────────────────────────────────┐
│  Open browser:                  │
│  http://localhost:8080  (PHP)   │
│  http://localhost:5000  (Python)│
│  http://localhost:3000  (Ruby)  │
│  http://localhost:8081  (phpMyAdmin)│
└─────────────────────────────────┘
```

## Port Mapping

```
Host Machine          Docker Container
─────────────────────────────────────
localhost:8080   →   PHP Apache :80
localhost:5000   →   Python Flask :5000
localhost:3000   →   Ruby Sinatra :3000
localhost:3001   →   React Dev :3000
localhost:4200   →   Angular Dev :4200
localhost:3306   →   MySQL :3306
localhost:5432   →   PostgreSQL :5432
localhost:8081   →   phpMyAdmin :80
localhost:8082   →   pgAdmin :80
```

## File Synchronization

```
Your Computer                Docker Container
─────────────────────────────────────────────
dev-sandbox/
  projects/
    php/
      index.php      ←→    /var/www/html/index.php
      config.php     ←→    /var/www/html/config.php
    
    python/
      app.py         ←→    /app/app.py
      models.py      ←→    /app/models.py
    
    ruby/
      app.rb         ←→    /app/app.rb
      config.ru      ←→    /app/config.ru

Changes sync automatically! No need to restart.
```

## Database Connections

### From Your Code (Inside Containers)

```
PHP Container → MySQL
┌─────────────────────────────────┐
│ Host: mysql                     │
│ Port: 3306                      │
│ User: $MYSQL_USER               │
│ Pass: $MYSQL_PASSWORD           │
└─────────────────────────────────┘

Python Container → PostgreSQL
┌─────────────────────────────────┐
│ Host: postgres                  │
│ Port: 5432                      │
│ User: $POSTGRES_USER            │
│ Pass: $POSTGRES_PASSWORD        │
└─────────────────────────────────┘
```

### From Your Computer (Database Tools)

```
Your DB Tool → MySQL
┌─────────────────────────────────┐
│ Host: localhost                 │
│ Port: 3306                      │
│ User: (from .env)               │
│ Pass: (from .env)               │
└─────────────────────────────────┘

Your DB Tool → PostgreSQL
┌─────────────────────────────────┐
│ Host: localhost                 │
│ Port: 5432                      │
│ User: (from .env)               │
│ Pass: (from .env)               │
└─────────────────────────────────┘
```

## Development Workflow

```
1. Edit Code
   ┌─────────────────────────┐
   │ Edit files in projects/ │
   │ Changes sync instantly  │
   └───────────┬─────────────┘
               ↓
2. View Changes
   ┌─────────────────────────┐
   │ Refresh browser         │
   │ Changes appear          │
   └───────────┬─────────────┘
               ↓
3. Debug (if needed)
   ┌─────────────────────────┐
   │ View logs:              │
   │ docker-compose logs -f  │
   └───────────┬─────────────┘
               ↓
4. Commit to Git
   ┌─────────────────────────┐
   │ git add .               │
   │ git commit -m "..."     │
   │ git push                │
   │                         │
   │ ✓ .env is ignored       │
   │ ✓ No passwords in code  │
   └─────────────────────────┘
```

## Container Lifecycle

```
Start
┌─────────────────────────────────┐
│ docker-compose up -d            │
│                                 │
│ Creates and starts:             │
│ ✓ PHP container                 │
│ ✓ Python container              │
│ ✓ Ruby container                │
│ ✓ Node container                │
│ ✓ MySQL container               │
│ ✓ PostgreSQL container          │
│ ✓ phpMyAdmin container          │
│ ✓ pgAdmin container             │
└─────────────────────────────────┘
                ↓
Running
┌─────────────────────────────────┐
│ All services available          │
│ Files sync automatically        │
│ Databases persist data          │
└─────────────────────────────────┘
                ↓
Stop
┌─────────────────────────────────┐
│ docker-compose down             │
│                                 │
│ Stops containers                │
│ ✓ Data is preserved             │
│ ✓ Files remain intact           │
└─────────────────────────────────┘
```

## Security Flow

```
Development
┌─────────────────────────────────┐
│ .env file (local only)          │
│ ├── Real passwords              │
│ └── Never committed             │
└─────────────────────────────────┘
                ↓
Code
┌─────────────────────────────────┐
│ Use environment variables       │
│ ├── getenv('PASSWORD')          │
│ ├── os.getenv('PASSWORD')       │
│ └── ENV['PASSWORD']             │
└─────────────────────────────────┘
                ↓
Git Repository
┌─────────────────────────────────┐
│ .env.example (template)         │
│ ├── Placeholder values          │
│ └── Safe to commit              │
│                                 │
│ .gitignore                      │
│ └── Excludes .env               │
└─────────────────────────────────┘
```

## Troubleshooting Decision Tree

```
Problem: Containers won't start
        ↓
Is Docker running?
├─ No → Start Docker Desktop
└─ Yes
    ↓
    Are ports available?
    ├─ No → Stop conflicting services
    └─ Yes
        ↓
        Does .env exist?
        ├─ No → Copy .env.example to .env
        └─ Yes
            ↓
            Check logs:
            docker-compose logs
```

```
Problem: Can't connect to database
        ↓
From where?
├─ Container → Use container name (mysql/postgres)
└─ Host → Use localhost
    ↓
    Wait 30 seconds for initialization
    ↓
    Still failing?
    └─ Check .env credentials
```

```
Problem: Changes not appearing
        ↓
Did you save the file?
├─ No → Save file
└─ Yes
    ↓
    Refresh browser
    ↓
    Still not working?
    └─ Check container logs:
       docker-compose logs -f [service]
```

## Quick Command Reference

```
┌─────────────────────────────────────────────────────┐
│ Common Commands                                     │
├─────────────────────────────────────────────────────┤
│ Start:        start.bat / ./start.sh                │
│ Stop:         stop.bat / ./stop.sh                  │
│ Logs:         docker-compose logs -f                │
│ Status:       docker-compose ps                     │
│ Restart:      docker-compose restart [service]      │
│ Shell:        docker exec -it dev-[service] bash    │
│ Reset:        docker-compose down -v                │
└─────────────────────────────────────────────────────┘
```

## Success Indicators

```
✓ All containers running
  docker-compose ps shows "Up" for all services

✓ Services accessible
  All URLs respond (8080, 5000, 3000, 8081, 8082)

✓ Database connections work
  Example pages show "Connected Successfully"

✓ Files sync
  Edit file → Save → Refresh browser → See changes

✓ Git is safe
  .env not in git status
  No passwords in code
```

## Next Steps

```
1. Read Documentation
   ├── QUICK_START.md
   ├── README.md
   └── SECURITY.md

2. Try Examples
   ├── projects/php/index.php
   ├── projects/python/app.py
   └── projects/ruby/app.rb

3. Build Your Project
   ├── Choose language
   ├── Create files in projects/
   └── Start coding!

4. Commit Safely
   ├── Check .gitignore
   ├── Review changes
   └── Push to GitHub
```
