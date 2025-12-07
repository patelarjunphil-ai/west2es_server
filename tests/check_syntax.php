<?php
/**
 * Syntax Check Tool
 * Scans all PHP files in the project and runs `php -l` (lint) on them.
 * This detects syntax errors (missing semicolons, mismatched braces) 
 * without executing the code.
 */

$directories = ['src', 'functions', 'pages', 'includes', 'tests'];
$extensions = ['php'];
$passed = 0;
$failed = 0;
$failedFiles = [];

echo "🚀 Starting Project-wide Syntax Check...\n";
echo "=======================================\n";

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(realpath(__DIR__ . '/..'))
);

foreach ($iterator as $file) {
    if ($file->isDir()) continue;
    
    // Check extension
    if ($file->getExtension() !== 'php') continue;
    
    // Skip vendor, node_modules, tests, and temp_folder
    if (strpos($file->getPathname(), 'vendor') !== false) continue;
    if (strpos($file->getPathname(), 'node_modules') !== false) continue;
    // Skip tests folder as requested
    if (strpos($file->getPathname(), DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR) !== false) continue;
    if (strpos($file->getPathname(), 'tests' . DIRECTORY_SEPARATOR) !== false) continue;
    // Skip temp folder
    if (strpos($file->getPathname(), 'temp_folder') !== false) continue;

    echo "Checking: " . $file->getFilename() . " ... ";
    
    $output = [];
    $returnVar = 0;
    // 2>&1 redirects stderr to stdout so we capture errors
    exec("php -l \"" . $file->getPathname() . "\" 2>&1", $output, $returnVar);

    // Filter out XDebug warnings to verify real status
    $realOutput = array_filter($output, function($line) {
        return strpos($line, 'Expected') === false && // Filter XDebug "Expected" msg if any
               strpos($line, 'No syntax errors') === false &&
               strpos($line, 'Xdebug') === false &&
               strpos($line, 'Module') === false &&
               trim($line) !== '';
    });

    // If return code is 0, it means no syntax error found by PHP CLI
    if ($returnVar === 0) {
        $passed++;
        echo "✅ OK\n";
    } else {
        $failed++;
        echo "❌ FAILED\n";
        $failedFiles[] = [
            'file' => $file->getPathname(),
            'error' => implode("\n", $realOutput)
        ];
    }
}

echo "\n📊 Syntax Check Report\n";
echo "====================\n";
echo "Total Files Scanned: " . ($passed + $failed) . "\n";
echo "Passed: $passed\n";
echo "Failed: $failed\n";

if ($failed > 0) {
    echo "\n🚨 Syntax Errors Found in the Following Files:\n";
    foreach ($failedFiles as $fail) {
        echo "\n📄 " . $fail['file'] . "\n";
        echo "---------------------------------------------------\n";
        echo $fail['error'] . "\n";
    }
    exit(1);
} else {
    echo "\n🎉 No syntax errors found in your project!\n";
    exit(0);
}
