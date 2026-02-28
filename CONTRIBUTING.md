# Contributing to AG Photography Gallery

Thank you for your interest in contributing to AG Photography Gallery! This document provides guidelines and instructions for contributing to the project.

## 🤝 How to Contribute

### Reporting Bugs

If you find a bug, please create an issue with:
- Clear description of the problem
- Steps to reproduce
- Expected behavior
- Actual behavior
- System information (PHP version, MySQL version, OS)
- Screenshots if applicable

### Suggesting Features

Feature requests are welcome! Please include:
- Clear description of the feature
- Use case and benefits
- Potential implementation approach
- Any relevant examples or mockups

### Code Contributions

1. **Fork the Repository**
   ```bash
   git clone https://github.com/yourusername/ag-photography-gallery.git
   cd ag-photography-gallery
   ```

2. **Create a Feature Branch**
   ```bash
   git checkout -b feature/your-feature-name
   ```

3. **Make Your Changes**
   - Follow the coding standards (see below)
   - Write tests for new functionality
   - Update documentation as needed

4. **Test Your Changes**
   ```bash
   composer test
   php tests/run_all_property_tests.php
   ```

5. **Commit Your Changes**
   ```bash
   git add .
   git commit -m "Add: Brief description of your changes"
   ```

6. **Push to Your Fork**
   ```bash
   git push origin feature/your-feature-name
   ```

7. **Create a Pull Request**
   - Provide a clear description of changes
   - Reference any related issues
   - Include screenshots for UI changes

## 📝 Coding Standards

### PHP Standards

- Follow **PSR-12** coding style
- Use **PSR-4** autoloading
- Type hints for function parameters and return types
- DocBlocks for all classes and methods
- Meaningful variable and function names

Example:
```php
<?php

namespace ImageGalleryCMS\Enrichment;

/**
 * Service for enriching images with web-sourced information
 */
class WebEnrichmentService
{
    private PDO $db;
    
    /**
     * Constructor
     * 
     * @param PDO $db Database connection
     */
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }
    
    /**
     * Enrich an image by its common name
     * 
     * @param string $commonName The common name of the species
     * @return EnrichmentData The enrichment data
     */
    public function enrichByCommonName(string $commonName): EnrichmentData
    {
        // Implementation
    }
}
```

### Database Standards

- Use prepared statements for all queries
- Follow naming conventions:
  - Tables: `snake_case` (e.g., `enrichment_data`)
  - Columns: `snake_case` (e.g., `common_name`)
  - Indexes: `idx_column_name`
  - Foreign keys: `fk_table_column`

Example:
```php
$stmt = $db->prepare("SELECT * FROM media WHERE common_name = ?");
$stmt->execute([$commonName]);
```

### JavaScript Standards

- Use ES6+ features
- Semicolons required
- 2-space indentation
- Meaningful variable names
- Comments for complex logic

### CSS Standards

- Use CSS custom properties for theming
- BEM naming convention for classes
- Mobile-first responsive design
- Comments for sections

## 🧪 Testing

### Writing Tests

- Write tests for all new functionality
- Use PHPUnit for unit tests
- Use Eris for property-based tests
- Aim for high code coverage

Example test:
```php
<?php

namespace ImageGalleryCMS\Tests;

use PHPUnit\Framework\TestCase;
use ImageGalleryCMS\Enrichment\WebEnrichmentService;

class WebEnrichmentServiceTest extends TestCase
{
    public function testEnrichByCommonName()
    {
        $service = new WebEnrichmentService($this->db);
        $result = $service->enrichByCommonName('Dipper');
        
        $this->assertNotNull($result->latinName);
        $this->assertNotEmpty($result->description);
    }
}
```

### Running Tests

```bash
# Run all tests
composer test

# Run specific test file
./vendor/bin/phpunit tests/YourTest.php

# Run property-based tests
php tests/run_all_property_tests.php
```

## 📚 Documentation

### Code Documentation

- All public methods must have DocBlocks
- Include parameter types and return types
- Describe what the method does, not how
- Include `@throws` for exceptions

### README Updates

- Update README.md for new features
- Add configuration examples
- Update troubleshooting section if needed

### Changelog

- Update CHANGELOG.md with your changes
- Follow [Keep a Changelog](https://keepachangelog.com/) format
- Include version number and date

## 🔒 Security

### Reporting Security Issues

**DO NOT** create public issues for security vulnerabilities.

Instead:
1. Email security concerns to [security email]
2. Include detailed description
3. Provide steps to reproduce
4. Allow time for fix before public disclosure

### Security Best Practices

- Never commit sensitive data (passwords, API keys)
- Use prepared statements for database queries
- Validate and sanitize all user input
- Use HTTPS in production
- Follow OWASP guidelines

## 🎨 UI/UX Guidelines

### Design Principles

- Dark theme with pastel accents
- Mobile-first responsive design
- Accessibility (WCAG 2.1 AA)
- Consistent spacing and typography
- Clear visual hierarchy

### Color Palette

```css
--bg-primary: #000000;
--bg-secondary: #1a1a2e;
--text-primary: #e0e0e0;
--text-secondary: #a8dadc;
--accent-primary: #e94560;
```

## 📋 Commit Message Guidelines

Use conventional commits format:

```
<type>(<scope>): <subject>

<body>

<footer>
```

### Types

- `feat`: New feature
- `fix`: Bug fix
- `docs`: Documentation changes
- `style`: Code style changes (formatting)
- `refactor`: Code refactoring
- `test`: Adding or updating tests
- `chore`: Maintenance tasks

### Examples

```
feat(enrichment): Add sexual differences extraction from BTO

- Extract male/female/juvenile descriptions
- Add sexual_differences column to database
- Update UI to display sexual differences

Closes #123
```

```
fix(upload): Handle RAW file conversion errors

- Add error handling for ImageMagick failures
- Log conversion errors
- Show user-friendly error messages

Fixes #456
```

## 🔄 Pull Request Process

1. **Update Documentation**
   - README.md if needed
   - Code comments
   - CHANGELOG.md

2. **Ensure Tests Pass**
   - All existing tests pass
   - New tests added for new features
   - Code coverage maintained or improved

3. **Code Review**
   - Address reviewer feedback
   - Make requested changes
   - Keep discussion professional and constructive

4. **Merge Requirements**
   - At least one approval from maintainer
   - All tests passing
   - No merge conflicts
   - Documentation updated

## 🏗️ Development Setup

### Prerequisites

- PHP 7.4+
- MySQL 8.0+
- Composer
- Git

### Setup Steps

1. Clone repository
2. Install dependencies: `composer install`
3. Copy `.env.example` to `.env`
4. Configure database credentials
5. Run installation: `php install.php`
6. Start development server: `php -S localhost:8000 -t public`

### Development Tools

- **PHPUnit**: Testing framework
- **Eris**: Property-based testing
- **PHP CodeSniffer**: Code style checking
- **PHPStan**: Static analysis

## 📞 Getting Help

- Create an issue for questions
- Check existing issues and documentation
- Join discussions in pull requests
- Contact maintainers via email

## 📜 License

By contributing, you agree that your contributions will be licensed under the same license as the project (Proprietary).

## 🙏 Thank You

Thank you for contributing to AG Photography Gallery! Your efforts help make this project better for everyone.

---

**Maintainer**: Andy Guppy (The Disabled Developer)
**Contact**: [Facebook](https://www.facebook.com/BigGuppy2/)
