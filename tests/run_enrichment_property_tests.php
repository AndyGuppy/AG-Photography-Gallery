<?php

/**
 * Test runner for enrichment property tests
 * Tests Property 15: Enrichment query execution
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/Property/EnrichmentQueryPropertyTest.php';

use PHPUnit\TextUI\Command;

echo "=== Running Enrichment Property Tests ===\n\n";
echo "Testing Property 15: Enrichment query execution\n";
echo "Validates: Requirements 3.1\n\n";

// Run the test
$command = new Command();
$command->run([
    'phpunit',
    '--bootstrap', __DIR__ . '/../vendor/autoload.php',
    '--colors=always',
    __DIR__ . '/Property/EnrichmentQueryPropertyTest.php'
], false);
