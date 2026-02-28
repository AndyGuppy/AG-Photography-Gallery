# Image Gallery CMS - Testing Guide

## Overview

This project uses a dual testing approach combining unit tests and property-based tests for comprehensive coverage.

## Test Types

### Property-Based Tests
Located in `tests/Property/`, these tests verify universal properties that should hold true across all valid executions using the Eris library.

### Unit Tests
Located in `tests/Unit/`, these tests verify specific examples, edge cases, and error conditions.

### Manual Tests
Located in `tests/`, these are standalone scripts for manual testing during development.

## Setup

### Install Dependencies

```bash
composer install
```

This will install:
- PHPUnit 9.5+ for test execution
- Eris 0.14+ for property-based testing

### Database Setup

Ensure your database is configured and the schema is created:

```bash
php setup.php
```

## Running Tests

### Run All Tests

```bash
vendor/bin/phpunit
```

### Run Property Tests Only

```bash
vendor/bin/phpunit --testsuite "Property Tests"
```

### Run Unit Tests Only

```bash
vendor/bin/phpunit --testsuite "Unit Tests"
```

### Run Specific Test File

```bash
vendor/bin/phpunit tests/Property/AuthenticationPropertyTest.php
```

### Run with Coverage Report

```bash
vendor/bin/phpunit --coverage-html coverage/
```

## Property-Based Testing Configuration

### Eris Configuration

Property tests use Eris with the following defaults:
- **Iterations**: 100 per property test (configurable)
- **Shrinking**: Enabled to find minimal failing examples
- **Seed**: Random (can be fixed for reproducibility)

### Test Tagging Format

All property tests follow this format:

```php
/**
 * @test
 * Feature: image-gallery-cms, Property X: Property Name
 * 
 * Description of the property being tested.
 * 
 * Validates: Requirements X.Y, X.Z
 */
public function testPropertyX_PropertyName(): void
{
    // Property test implementation
}
```

## Current Test Coverage

### Completed Property Tests

- ✅ Property 31: Credential verification (Authentication)
  - Valid credentials acceptance
  - Invalid credentials rejection
  - Non-existent user rejection
  - Empty credentials rejection
  - Case sensitivity verification

### Pending Property Tests

See `.kiro/specs/image-gallery-cms/tasks.md` for the complete list of property tests to be implemented.

## Manual Testing

### Authentication System

Run the manual authentication test:

```bash
php tests/manual_auth_test.php
```

This will test:
- Admin user creation
- Login with valid/invalid credentials
- Session validation
- Password change
- Logout
- Session timeout

## Troubleshooting

### Session Issues

If you encounter session-related test failures:

1. Ensure PHP session directory is writable
2. Check that no other process is holding session locks
3. Clear session files: `rm -rf /tmp/sess_*` (Linux) or check `session.save_path` in php.ini

### Database Connection Issues

If tests fail with database connection errors:

1. Verify database credentials in `.env` file
2. Ensure database server is running
3. Check that the database schema is created
4. Verify database user has appropriate permissions

### Eris Generator Issues

If property tests fail with generator errors:

1. Check that generators produce valid data for your use case
2. Use `suchThat()` to filter invalid generated values
3. Reduce iteration count if tests are too slow
4. Check Eris documentation for generator options

## Best Practices

### Writing Property Tests

1. **Focus on invariants**: Test properties that should always hold true
2. **Use appropriate generators**: Choose generators that produce realistic test data
3. **Keep tests independent**: Each test should be self-contained
4. **Clean up after tests**: Use setUp() and tearDown() to manage state
5. **Document properties**: Clearly describe what property is being tested

### Writing Unit Tests

1. **Test specific cases**: Focus on edge cases and error conditions
2. **Use descriptive names**: Test names should explain what is being tested
3. **One assertion per test**: Keep tests focused and easy to debug
4. **Mock external dependencies**: Isolate the code under test
5. **Test error handling**: Verify that errors are handled gracefully

## Continuous Integration

Tests should be run automatically on:
- Every commit (pre-commit hook)
- Every pull request (CI pipeline)
- Before deployment (release pipeline)

## Test Coverage Goals

- **Unit test coverage**: 80% of code paths
- **Property test coverage**: All 67 correctness properties
- **Integration test coverage**: All component interactions
- **End-to-end test coverage**: Critical user workflows
