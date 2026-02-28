<?php

/**
 * Test Runner for Invalid File Rejection Property Test
 * 
 * This script runs the property-based test for invalid file rejection.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use PHPUnit\TextUI\Command;

echo "===========================================\n";
echo "Invalid File Rejection Property Test\n";
echo "===========================================\n\n";

echo "Running Property 2: Invalid file rejection\n";
echo "Validates: Requirements 1.3, 9.6, 9.7, 9.8\n\n";

// Set up PHPUnit arguments
$_SERVER['argv'] = [
    'phpunit',
    '--colors=always',
    '--verbose',
    '--testdox',
    __DIR__ . '/Property/InvalidFileRejectionPropertyTest.php'
];

// Reset argc to match argv
$_SERVER['argc'] = count($_SERVER['argv']);

// Run PHPUnit
$command = new Command();
exit($command->run($_SERVER['argv'], false));
