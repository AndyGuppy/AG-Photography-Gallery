<?php
/**
 * Run Basic Upload Infrastructure Tests (Tasks 2-5)
 * 
 * This script runs all property-based tests for the basic upload infrastructure:
 * - Task 2: Authentication system
 * - Task 3: Admin login page and session middleware
 * - Task 4: File upload handler and validation
 * - Task 5: Image storage and folder organization
 */

require_once __DIR__ . '/../config/bootstrap.php';

echo "=== Running Basic Upload Infrastructure Tests (Tasks 2-5) ===\n\n";

$totalPassed = 0;
$totalFailed = 0;
$testSuites = [];

// Test Suite 1: Authentication Property Tests (Task 2)
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "Task 2: Authentication System Tests\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

ob_start();
passthru('php ' . __DIR__ . '/manual_auth_test.php', $authResult);
$authOutput = ob_get_clean();

if ($authResult === 0) {
    echo "✓ Authentication tests PASSED\n";
    $totalPassed++;
    $testSuites['Task 2: Authentication'] = 'PASSED';
} else {
    echo "✗ Authentication tests FAILED\n";
    echo $authOutput . "\n";
    $totalFailed++;
    $testSuites['Task 2: Authentication'] = 'FAILED';
}
echo "\n";

// Test Suite 2: Upload Handler Property Tests (Task 4)
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "Task 4: File Upload Handler and Validation Tests\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

ob_start();
passthru('php ' . __DIR__ . '/run_upload_property_test.php', $uploadResult);
$uploadOutput = ob_get_clean();

if ($uploadResult === 0) {
    echo "✓ Upload handler tests PASSED\n";
    $totalPassed++;
    $testSuites['Task 4: Upload Handler'] = 'PASSED';
} else {
    echo "✗ Upload handler tests FAILED\n";
    echo $uploadOutput . "\n";
    $totalFailed++;
    $testSuites['Task 4: Upload Handler'] = 'FAILED';
}
echo "\n";

// Test Suite 3: Image Storage Property Tests (Task 5)
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "Task 5: Image Storage and Folder Organization Tests\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

ob_start();
passthru('php ' . __DIR__ . '/run_storage_property_tests.php', $storageResult);
$storageOutput = ob_get_clean();

if ($storageResult === 0) {
    echo "✓ Image storage tests PASSED\n";
    $totalPassed++;
    $testSuites['Task 5: Image Storage'] = 'PASSED';
} else {
    echo "✗ Image storage tests FAILED\n";
    echo $storageOutput . "\n";
    $totalFailed++;
    $testSuites['Task 5: Image Storage'] = 'FAILED';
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
    echo "\n✓ ALL BASIC UPLOAD INFRASTRUCTURE TESTS PASSED!\n";
    echo "\nTask 6 Checkpoint: Basic upload infrastructure is working correctly.\n";
    exit(0);
} else {
    echo "\n✗ SOME TESTS FAILED!\n";
    echo "\nTask 6 Checkpoint: Please review and fix the failing tests.\n";
    exit(1);
}
