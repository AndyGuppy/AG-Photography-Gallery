<?php
/**
 * Run All Property Tests
 * 
 * This script runs all property-based tests without requiring full PHPUnit installation.
 */

require_once __DIR__ . '/../config/bootstrap.php';

echo "=== Running All Property-Based Tests ===\n\n";

$totalPassed = 0;
$totalFailed = 0;
$testSuites = [];

// Test Suite 1: Authentication Property Tests
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "Test Suite 1: Authentication Property Tests\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

ob_start();
passthru('php ' . __DIR__ . '/manual_auth_test.php', $authResult);
$authOutput = ob_get_clean();

if ($authResult === 0) {
    echo "✓ Authentication tests PASSED\n";
    $totalPassed++;
    $testSuites['Authentication'] = 'PASSED';
} else {
    echo "✗ Authentication tests FAILED\n";
    $totalFailed++;
    $testSuites['Authentication'] = 'FAILED';
}
echo "\n";

// Test Suite 2: Valid File Upload Property Tests
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "Test Suite 2: Valid File Upload Property Tests\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

ob_start();
passthru('php ' . __DIR__ . '/run_upload_property_test.php', $uploadResult);
$uploadOutput = ob_get_clean();

if ($uploadResult === 0) {
    echo "✓ Upload property tests PASSED\n";
    $totalPassed++;
    $testSuites['Upload'] = 'PASSED';
} else {
    echo "✗ Upload property tests FAILED\n";
    $totalFailed++;
    $testSuites['Upload'] = 'FAILED';
}
echo "\n";

// Summary
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "Test Summary\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

foreach ($testSuites as $suite => $status) {
    $icon = $status === 'PASSED' ? '✓' : '✗';
    echo "{$icon} {$suite}: {$status}\n";
}

echo "\n";
echo "Total Test Suites Passed: {$totalPassed}\n";
echo "Total Test Suites Failed: {$totalFailed}\n";
echo "Total Test Suites: " . ($totalPassed + $totalFailed) . "\n";

if ($totalFailed === 0) {
    echo "\n✓ ALL PROPERTY TESTS PASSED!\n";
    exit(0);
} else {
    echo "\n✗ SOME PROPERTY TESTS FAILED!\n";
    exit(1);
}
