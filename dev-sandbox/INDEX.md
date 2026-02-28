# Development Sandbox - Documentation Index

## Getting Started

1. **[QUICK_START.md](QUICK_START.md)** - 5-minute setup guide
2. **[README.md](README.md)** - Complete documentation
3. **[SECURITY.md](SECURITY.md)** - GitHub security guidelines

## Configuration Files

- **docker-compose.yml** - Main Docker configuration
- **.env.example** - Environment variable template
- **.gitignore** - Git ignore rules

## Scripts

### Windows
- **start.bat** - Start all containers
- **stop.bat** - Stop all containers

### Linux/Mac
- **start.sh** - Start all containers
- **stop.sh** - Stop all containers

## Documentation

- **[USAGE_EXAMPLES.md](USAGE_EXAMPLES.md)** - Code examples for all languages
- **[CHANGELOG.md](CHANGELOG.md)** - Version history
- **[SECURITY.md](SECURITY.md)** - Security best practices

## Project Directories

```
projects/
├── php/          - PHP projects (http://localhost:8080)
├── python/       - Python projects (http://localhost:5000)
├── ruby/         - Ruby projects (http://localhost:3000)
├── react/        - React projects (http://localhost:3001)
└── angular/      - Angular projects (http://localhost:4200)
```

## Docker Configuration

```
docker/
├── php/          - PHP 8.2 + Apache + Composer
├── python/       - Python 3.11 + Flask
├── ruby/         - Ruby 3.2 + Rails + Sinatra
├── node/         - Node.js 20 + React + Angular CLI
└── mysql/        - MySQL initialization scripts
```

## Services

| Service | Port | URL |
|---------|------|-----|
| PHP | 8080 | http://localhost:8080 |
| Python | 5000 | http://localhost:5000 |
| Ruby | 3000 | http://localhost:3000 |
| React | 3001 | http://localhost:3001 |
| Angular | 4200 | http://localhost:4200 |
| MySQL | 3306 | localhost:3306 |
| PostgreSQL | 5432 | localhost:5432 |
| phpMyAdmin | 8081 | http://localhost:8081 |
| pgAdmin | 8082 | http://localhost:8082 |

## Quick Reference

### Start Everything
```bash
# Windows
start.bat

# Linux/Mac
./start.sh
```

### Stop Everything
```bash
# Windows
stop.bat

# Linux/Mac
./stop.sh
```

### Access Container
```bash
docker exec -it dev-php bash      # PHP
docker exec -it dev-python bash   # Python
docker exec -it dev-ruby bash     # Ruby
docker exec -it dev-node bash     # Node.js
```

### View Logs
```bash
docker-compose logs -f            # All services
docker-compose logs -f php        # Specific service
```

## Security Checklist

Before committing to GitHub:

- [ ] .env file is NOT in git (check with `git status`)
- [ ] No passwords in code files
- [ ] .env.example has only placeholders
- [ ] .gitignore includes .env
- [ ] Environment variables used in code
- [ ] Reviewed changes with `git diff`

## Support

### Common Issues

1. **Port conflicts**: Stop other services using ports 3000-5000, 8080-8082
2. **Database connection**: Wait 30 seconds for initialization on first run
3. **Permission errors**: Check Docker Desktop has file sharing enabled
4. **Container won't start**: Check Docker Desktop is running

### Troubleshooting Commands

```bash
# Check container status
docker-compose ps

# View detailed logs
docker-compose logs

# Restart service
docker-compose restart php

# Reset everything
docker-compose down -v
docker-compose up -d
```

## Learning Resources

### PHP
- [PHP Manual](https://www.php.net/manual/)
- [Laravel Documentation](https://laravel.com/docs)
- [Composer](https://getcomposer.org/)

### Python
- [Python Documentation](https://docs.python.org/)
- [Flask Documentation](https://flask.palletsprojects.com/)
- [Django Documentation](https://docs.djangoproject.com/)

### Ruby
- [Ruby Documentation](https://www.ruby-lang.org/en/documentation/)
- [Rails Guides](https://guides.rubyonrails.org/)
- [Sinatra Documentation](http://sinatrarb.com/)

### JavaScript
- [React Documentation](https://react.dev/)
- [Angular Documentation](https://angular.io/docs)
- [Node.js Documentation](https://nodejs.org/docs/)

## Author

**The Disabled Developer** (Andy Guppy)

- LinkedIn: https://www.linkedin.com/in/andyguppy/
- Facebook: https://www.facebook.com/BigGuppy2/
- Portfolio: AG Photography Gallery

### Background
- 40+ years of birdwatching experience
- Dedicated father to loving family
- CodeClan Professional Development Award (2016-2017)
  - Ruby, Rails, Java, Android, JavaScript, React, PHP
  - TDD, OOP, Full-Stack Development
- HNC Electrical & Electronic Engineering (1991-1992)

## License

Free to use for personal and commercial projects.

---

**Need Help?** Check the documentation files above or review the example code in the projects/ directories.
