# Security Guidelines for GitHub Commits

## Critical Rules

### 🚫 NEVER Commit:
1. `.env` file (contains real passwords)
2. Database credentials
3. API keys or tokens
4. Private keys or certificates
5. Personal information
6. Production configuration files

### ✅ ALWAYS Commit:
1. `.env.example` (with placeholder values only)
2. `.gitignore` file
3. Documentation
4. Source code (without credentials)
5. Configuration templates

## Pre-Commit Checklist

Before every `git commit`, verify:

- [ ] `.env` is in `.gitignore`
- [ ] No passwords in code files
- [ ] `.env.example` has only placeholders
- [ ] No API keys in source code
- [ ] Database dumps don't contain sensitive data
- [ ] Log files are excluded

## How to Check

### 1. Verify .gitignore is working

```bash
# Check what will be committed
git status

# If .env appears, it's NOT ignored!
# Add it to .gitignore immediately
```

### 2. Search for potential secrets

```bash
# Search for common password patterns
git grep -i "password.*=" 
git grep -i "api_key.*="
git grep -i "secret.*="

# Check staged files
git diff --cached
```

### 3. Use git-secrets (optional)

```bash
# Install git-secrets
# Windows: Download from GitHub
# Mac: brew install git-secrets
# Linux: apt-get install git-secrets

# Setup
git secrets --install
git secrets --register-aws
```

## Environment Variable Best Practices

### PHP Example
```php
<?php
// ❌ WRONG - Never hardcode
$password = "mySecretPassword123";

// ✅ CORRECT - Use environment variables
$password = getenv('MYSQL_PASSWORD');
$password = $_ENV['MYSQL_PASSWORD'];
```

### Python Example
```python
# ❌ WRONG
password = "mySecretPassword123"

# ✅ CORRECT
import os
password = os.getenv('MYSQL_PASSWORD')

# Or use python-dotenv
from dotenv import load_dotenv
load_dotenv()
password = os.getenv('MYSQL_PASSWORD')
```

### Ruby Example
```ruby
# ❌ WRONG
password = "mySecretPassword123"

# ✅ CORRECT
password = ENV['MYSQL_PASSWORD']

# Or use dotenv gem
require 'dotenv/load'
password = ENV['MYSQL_PASSWORD']
```

### JavaScript/Node.js Example
```javascript
// ❌ WRONG
const password = "mySecretPassword123";

// ✅ CORRECT
const password = process.env.MYSQL_PASSWORD;

// Or use dotenv package
require('dotenv').config();
const password = process.env.MYSQL_PASSWORD;
```

## .env File Template

Your `.env.example` should look like this:

```bash
# Database Configuration
MYSQL_ROOT_PASSWORD=change_this_password
MYSQL_DATABASE=your_database_name
MYSQL_USER=your_username
MYSQL_PASSWORD=change_this_password

# NEVER use these placeholder values in production!
# Copy this file to .env and set real values
```

## What to Do If You Accidentally Commit Secrets

### 1. Immediate Actions
```bash
# Remove from latest commit (if not pushed)
git reset HEAD~1
# Edit files to remove secrets
git add .
git commit -m "Remove sensitive data"

# If already pushed - you MUST change the passwords!
# The secret is now public and compromised
```

### 2. Remove from Git History
```bash
# Use BFG Repo-Cleaner or git-filter-branch
# This is complex - better to prevent than fix!

# Simple case - remove file from history
git filter-branch --force --index-filter \
  "git rm --cached --ignore-unmatch .env" \
  --prune-empty --tag-name-filter cat -- --all
```

### 3. Change All Compromised Credentials
- Change all passwords immediately
- Rotate API keys
- Update production systems
- Notify team members

## GitHub Security Features

### Enable Secret Scanning
1. Go to repository Settings
2. Security & analysis
3. Enable "Secret scanning"

### Use GitHub Secrets for CI/CD
```yaml
# .github/workflows/deploy.yml
env:
  DB_PASSWORD: ${{ secrets.DB_PASSWORD }}
```

## Docker-Specific Security

### Don't Build Images with Secrets
```dockerfile
# ❌ WRONG
ENV MYSQL_PASSWORD=mypassword

# ✅ CORRECT - Pass at runtime
# Use docker-compose.yml with .env file
```

### Use Docker Secrets (Production)
```yaml
# docker-compose.yml (production)
secrets:
  db_password:
    file: ./secrets/db_password.txt
```

## Code Review Checklist

Before approving pull requests:

- [ ] No hardcoded credentials
- [ ] Environment variables used correctly
- [ ] .env not in commit
- [ ] .gitignore includes sensitive files
- [ ] No API keys in code
- [ ] No database dumps with real data
- [ ] Configuration files use templates

## Tools to Help

### 1. git-secrets
Prevents committing secrets

### 2. truffleHog
Scans git history for secrets

### 3. GitGuardian
Real-time secret detection

### 4. Pre-commit hooks
```bash
# .git/hooks/pre-commit
#!/bin/bash
if git diff --cached --name-only | grep -q "^.env$"; then
    echo "ERROR: Attempting to commit .env file!"
    exit 1
fi
```

## Emergency Contacts

If you discover exposed secrets:
1. Change passwords immediately
2. Notify team lead
3. Check access logs for unauthorized use
4. Document the incident

## Remember

> "The best way to keep secrets is to never commit them in the first place."

- Use `.env` for local development
- Use environment variables in code
- Keep `.env.example` as a template
- Review commits before pushing
- Enable GitHub security features

## Questions?

If unsure whether something is safe to commit, ask yourself:
- Would I be comfortable if this was public?
- Does this contain any passwords or keys?
- Could someone use this to access our systems?

When in doubt, **don't commit it**.
