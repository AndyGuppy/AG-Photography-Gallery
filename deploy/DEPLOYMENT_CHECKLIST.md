# Deployment Checklist - Image Gallery CMS

Use this checklist to ensure a smooth deployment to production.

## Pre-Deployment (Local)

### Code Review
- [ ] All features tested locally
- [ ] No debug code or console.log statements
- [ ] Error handling implemented for all critical functions
- [ ] Code follows project conventions
- [ ] No hardcoded credentials or sensitive data

### Testing
- [ ] All unit tests passing
- [ ] Property-based tests passing
- [ ] Manual testing of critical workflows:
  - [ ] Admin login/logout
  - [ ] Image upload
  - [ ] Image editing
  - [ ] Image deletion
  - [ ] Page creation/editing
  - [ ] Map visualization
  - [ ] Public gallery viewing

### Configuration
- [ ] `.env.example` updated with all required variables
- [ ] Production `.env` file prepared (DO NOT commit)
- [ ] Database credentials ready
- [ ] File upload limits configured appropriately
- [ ] Session timeout configured

### Dependencies
- [ ] Composer dependencies up to date
- [ ] No development dependencies in production
- [ ] All required PHP extensions documented

### Security
- [ ] Default admin password will be changed after deployment
- [ ] SQL injection prevention verified (prepared statements)
- [ ] XSS prevention verified (output escaping)
- [ ] CSRF protection implemented
- [ ] File upload validation implemented
- [ ] Sensitive files not web-accessible (.env, config/)

## Deployment Preparation

### Cleanup
- [ ] Run `php deploy/analyze_duplicates.php` to check for code issues
- [ ] Run `php deploy/cleanup_dev_files.php --dry-run` to preview cleanup
- [ ] Run `php deploy/cleanup_dev_files.php` to remove dev files
- [ ] Verify no test files remain in codebase

### Build
- [ ] Run `composer install --no-dev --optimize-autoloader`
- [ ] Verify vendor directory is complete
- [ ] Check autoloader is working

### Package
- [ ] Run deployment script: `./deploy/deploy_to_server.sh`
- [ ] Verify deployment archive created
- [ ] Test archive extraction locally
- [ ] Review `DEPLOYMENT_INFO.txt`

## Server Preparation

### Server Requirements
- [ ] PHP 7.4+ installed
- [ ] MySQL 8.0+ or MariaDB 10.5+ installed
- [ ] Apache/Nginx installed and configured
- [ ] Required PHP extensions installed:
  - [ ] PDO
  - [ ] PDO_MySQL
  - [ ] GD or ImageMagick
  - [ ] EXIF
  - [ ] mbstring
  - [ ] fileinfo
  - [ ] curl
  - [ ] json
- [ ] FFmpeg installed (optional, for video support)

### Server Configuration
- [ ] Web server configured (Apache/Nginx)
- [ ] Document root points to `public/` directory
- [ ] URL rewriting enabled (mod_rewrite for Apache)
- [ ] PHP memory limit: 256MB minimum
- [ ] PHP upload limits configured:
  - [ ] `upload_max_filesize = 50M`
  - [ ] `post_max_size = 50M`
  - [ ] `max_execution_time = 300`
- [ ] PHP error logging enabled
- [ ] PHP display_errors disabled (production)

### SSL/HTTPS
- [ ] SSL certificate obtained
- [ ] SSL certificate installed
- [ ] HTTPS redirect configured
- [ ] Mixed content warnings resolved

## Deployment

### File Upload
- [ ] Upload files to server via SCP/FTP/Git
- [ ] Verify all files uploaded successfully
- [ ] Check file integrity (compare file counts)

### Directory Structure
- [ ] Create required directories:
  - [ ] `public/admin/uploads/media/`
  - [ ] `logs/`
- [ ] Verify directory structure matches local

### Permissions
- [ ] Set ownership: `chown -R www-data:www-data /path/to/app`
- [ ] Set directory permissions: `find . -type d -exec chmod 755 {} \;`
- [ ] Set file permissions: `find . -type f -exec chmod 644 {} \;`
- [ ] Set writable directories:
  - [ ] `chmod -R 775 public/admin/uploads`
  - [ ] `chmod -R 775 logs`
- [ ] Verify `.env` is not web-accessible

### Configuration
- [ ] Copy `.env.example` to `.env`
- [ ] Edit `.env` with production settings:
  - [ ] Database credentials
  - [ ] APP_ENV=production
  - [ ] APP_DEBUG=false
  - [ ] Session timeout
  - [ ] Upload limits
- [ ] Verify `.env` file permissions (600 or 640)

### Database Setup
- [ ] Create database user with appropriate privileges
- [ ] Run: `php deploy/install_database.php`
- [ ] Verify all tables created (15 tables)
- [ ] Verify admin user created
- [ ] Test database connection

## Post-Deployment

### Verification
- [ ] Access public homepage: `http://your-domain.com/`
- [ ] Access admin login: `http://your-domain.com/admin/login.php`
- [ ] Login with default credentials (admin/admin123)
- [ ] Change admin password immediately
- [ ] Test image upload
- [ ] Test image editing
- [ ] Test image deletion
- [ ] Test page creation
- [ ] Test map visualization
- [ ] Test public gallery
- [ ] Verify HTTPS working (if configured)

### Performance
- [ ] Test page load times
- [ ] Verify image thumbnails loading
- [ ] Check database query performance
- [ ] Monitor server resource usage

### Security
- [ ] Admin password changed from default
- [ ] `.env` file not accessible via web
- [ ] Directory listing disabled
- [ ] Error messages don't expose sensitive info
- [ ] File upload restrictions working
- [ ] Session security working (timeout, secure cookies)

### Monitoring
- [ ] Set up error log monitoring
- [ ] Configure log rotation
- [ ] Set up uptime monitoring
- [ ] Configure backup schedule

## Backup Strategy

### Initial Backup
- [ ] Backup database: `mysqldump -u user -p database > backup.sql`
- [ ] Backup uploads: `tar -czf uploads_backup.tar.gz public/admin/uploads/`
- [ ] Store backups securely off-server

### Automated Backups
- [ ] Configure daily database backups
- [ ] Configure weekly full backups
- [ ] Test backup restoration process
- [ ] Document backup/restore procedures

## Documentation

### Update Documentation
- [ ] Document production server details
- [ ] Document database credentials (securely)
- [ ] Document backup procedures
- [ ] Document deployment process
- [ ] Create runbook for common issues

### Handoff
- [ ] Provide admin credentials to client (securely)
- [ ] Provide server access details (if applicable)
- [ ] Provide documentation package
- [ ] Schedule training session (if needed)

## Rollback Plan

### Prepare Rollback
- [ ] Keep previous version backup
- [ ] Document rollback procedure
- [ ] Test rollback process (if possible)

### Rollback Steps (if needed)
1. [ ] Stop web server
2. [ ] Restore previous code version
3. [ ] Restore previous database backup
4. [ ] Restore previous uploads
5. [ ] Start web server
6. [ ] Verify rollback successful

## Maintenance

### Regular Tasks
- [ ] Monitor error logs weekly
- [ ] Review security logs weekly
- [ ] Update dependencies monthly
- [ ] Test backups monthly
- [ ] Review disk space monthly
- [ ] Update SSL certificates (before expiry)

### Updates
- [ ] Document update procedure
- [ ] Test updates in staging environment
- [ ] Schedule maintenance windows
- [ ] Notify users of planned downtime

## Sign-Off

### Deployment Team
- [ ] Developer sign-off: _________________ Date: _______
- [ ] QA sign-off: _________________ Date: _______
- [ ] DevOps sign-off: _________________ Date: _______

### Client/Stakeholder
- [ ] Client acceptance: _________________ Date: _______

## Notes

Use this space for deployment-specific notes, issues encountered, or deviations from the checklist:

```
[Add notes here]
```

---

**Deployment Date:** _____________

**Deployed By:** _____________

**Server:** _____________

**Domain:** _____________
