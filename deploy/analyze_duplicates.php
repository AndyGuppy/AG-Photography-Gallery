<?php
/**
 * Code Duplication Analyzer
 * 
 * This script analyzes the codebase for duplicate code and similar functions.
 * It helps identify refactoring opportunities.
 * 
 * Usage: php deploy/analyze_duplicates.php
 */

echo "=== Code Duplication Analysis ===\n\n";

$rootDir = dirname(__DIR__);
$srcDir = $rootDir . '/src';
$publicDir = $rootDir . '/public';

// Find all PHP files
$phpFiles = [];
$directories = [$srcDir, $publicDir];

foreach ($directories as $dir) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
    );
    
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $phpFiles[] = $file->getPathname();
        }
    }
}

echo "Found " . count($phpFiles) . " PHP files\n\n";

// Analyze for duplicate functions
echo "Analyzing for duplicate function names...\n";
echo "==========================================\n";

$functions = [];
$duplicateFunctions = [];

foreach ($phpFiles as $file) {
    $content = file_get_contents($file);
    
    // Find function definitions
    preg_match_all('/function\s+([a-zA-Z_][a-zA-Z0-9_]*)\s*\(/i', $content, $matches);
    
    foreach ($matches[1] as $functionName) {
        if (!isset($functions[$functionName])) {
            $functions[$functionName] = [];
        }
        $functions[$functionName][] = str_replace($rootDir . '/', '', $file);
    }
}

foreach ($functions as $name => $files) {
    if (count($files) > 1) {
        $duplicateFunctions[$name] = $files;
    }
}

if (empty($duplicateFunctions)) {
    echo "✓ No duplicate function names found\n";
} else {
    echo "Found " . count($duplicateFunctions) . " duplicate function names:\n\n";
    foreach ($duplicateFunctions as $name => $files) {
        echo "  Function: $name\n";
        foreach ($files as $file) {
            echo "    - $file\n";
        }
        echo "\n";
    }
}

// Analyze for similar code blocks
echo "\nAnalyzing for similar code patterns...\n";
echo "======================================\n";

$patterns = [
    'Database Connection' => '/new\s+PDO\s*\(/i',
    'File Upload Handling' => '/\$_FILES\[/i',
    'Session Start' => '/session_start\s*\(\s*\)/i',
    'Error Logging' => '/error_log\s*\(/i',
    'JSON Encoding' => '/json_encode\s*\(/i',
    'Password Hashing' => '/password_hash\s*\(/i',
    'File Existence Check' => '/file_exists\s*\(/i',
    'Directory Creation' => '/mkdir\s*\(/i',
];

$patternMatches = [];

foreach ($patterns as $patternName => $regex) {
    $matches = [];
    
    foreach ($phpFiles as $file) {
        $content = file_get_contents($file);
        $count = preg_match_all($regex, $content);
        
        if ($count > 0) {
            $matches[] = [
                'file' => str_replace($rootDir . '/', '', $file),
                'count' => $count
            ];
        }
    }
    
    if (count($matches) > 1) {
        $patternMatches[$patternName] = $matches;
    }
}

foreach ($patternMatches as $pattern => $matches) {
    echo "\n$pattern (found in " . count($matches) . " files):\n";
    
    // Sort by count descending
    usort($matches, function($a, $b) {
        return $b['count'] - $a['count'];
    });
    
    foreach (array_slice($matches, 0, 5) as $match) {
        echo "  - {$match['file']} ({$match['count']} occurrences)\n";
    }
    
    if (count($matches) > 5) {
        echo "  ... and " . (count($matches) - 5) . " more files\n";
    }
}

// Analyze for potential refactoring opportunities
echo "\n\nRefactoring Recommendations:\n";
echo "============================\n";

$recommendations = [];

// Check for repeated database connection code
if (isset($patternMatches['Database Connection']) && count($patternMatches['Database Connection']) > 3) {
    $recommendations[] = [
        'priority' => 'HIGH',
        'issue' => 'Multiple database connections',
        'suggestion' => 'Consider using a singleton pattern or dependency injection for database connections',
        'files' => count($patternMatches['Database Connection'])
    ];
}

// Check for repeated session starts
if (isset($patternMatches['Session Start']) && count($patternMatches['Session Start']) > 5) {
    $recommendations[] = [
        'priority' => 'MEDIUM',
        'issue' => 'Multiple session_start() calls',
        'suggestion' => 'Centralize session management in a bootstrap file or middleware',
        'files' => count($patternMatches['Session Start'])
    ];
}

// Check for repeated file operations
if (isset($patternMatches['File Existence Check']) && count($patternMatches['File Existence Check']) > 10) {
    $recommendations[] = [
        'priority' => 'LOW',
        'issue' => 'Repeated file existence checks',
        'suggestion' => 'Consider creating a FileSystem utility class',
        'files' => count($patternMatches['File Existence Check'])
    ];
}

// Check for duplicate functions
if (!empty($duplicateFunctions)) {
    $recommendations[] = [
        'priority' => 'HIGH',
        'issue' => 'Duplicate function names',
        'suggestion' => 'Review and consolidate duplicate functions, or use namespaces to avoid conflicts',
        'files' => count($duplicateFunctions)
    ];
}

if (empty($recommendations)) {
    echo "✓ No major refactoring opportunities identified\n";
} else {
    foreach ($recommendations as $rec) {
        $priority = $rec['priority'];
        $color = $priority === 'HIGH' ? "\033[31m" : ($priority === 'MEDIUM' ? "\033[33m" : "\033[36m");
        $reset = "\033[0m";
        
        echo "\n{$color}[$priority]{$reset} {$rec['issue']}\n";
        echo "  Files affected: {$rec['files']}\n";
        echo "  Suggestion: {$rec['suggestion']}\n";
    }
}

// Analyze file sizes
echo "\n\nLarge Files Analysis:\n";
echo "=====================\n";

$fileSizes = [];
foreach ($phpFiles as $file) {
    $size = filesize($file);
    $lines = count(file($file));
    
    if ($lines > 300) {
        $fileSizes[] = [
            'file' => str_replace($rootDir . '/', '', $file),
            'lines' => $lines,
            'size' => $size
        ];
    }
}

if (empty($fileSizes)) {
    echo "✓ No files exceed 300 lines\n";
} else {
    usort($fileSizes, function($a, $b) {
        return $b['lines'] - $a['lines'];
    });
    
    echo "Files with more than 300 lines:\n\n";
    foreach ($fileSizes as $fileInfo) {
        $sizeKb = round($fileInfo['size'] / 1024, 1);
        echo "  - {$fileInfo['file']}\n";
        echo "    Lines: {$fileInfo['lines']}, Size: {$sizeKb}KB\n";
        echo "    Suggestion: Consider splitting into smaller, focused classes\n\n";
    }
}

// Summary
echo "\n=== Analysis Complete ===\n\n";
echo "Summary:\n";
echo "- Total PHP files analyzed: " . count($phpFiles) . "\n";
echo "- Duplicate functions found: " . count($duplicateFunctions) . "\n";
echo "- Refactoring recommendations: " . count($recommendations) . "\n";
echo "- Large files (>300 lines): " . count($fileSizes) . "\n";
echo "\n";
