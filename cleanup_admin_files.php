<?php
require_once 'functions/db_connection.php';

// Define the uploads directory
$uploadsDir = __DIR__ . '/uploads/files/admin_files';

// 1. Fetch all valid file paths from the database
// We check both 'files' (if it stores paths) and 'file_versions'
// Assuming 'file_versions' stores the actual file paths on disk.
$validFiles = [];

try {
    // Get paths from file_versions
    $stmt = $pdo->query("SELECT file_path FROM file_versions");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Normalize path: remove leading slashes, ensure consistent separators
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $row['file_path']);
        // If path starts with west2es/uploads/files/admin_files, extract filename
        // Or just store the basename if we are only cleaning admin_files folder
        $filename = basename($path);
        $validFiles[] = $filename;
    }
    
    // Also check 'files' table if it has paths (legacy support or main file record)
    // Based on previous context, 'files' might not have file_path, but let's check just in case
    // $stmt = $pdo->query("SELECT file_path FROM files"); ...
    
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// 2. Scan the directory
if (!is_dir($uploadsDir)) {
    die("Directory not found: $uploadsDir");
}

$filesInDir = scandir($uploadsDir);
$deletedCount = 0;
$keptCount = 0;

echo "<h2>Cleaning Directory: $uploadsDir</h2>";
echo "<ul>";

foreach ($filesInDir as $file) {
    if ($file === '.' || $file === '..') {
        continue;
    }

    // Check if this file is in the valid files list
    if (!in_array($file, $validFiles)) {
        $filePath = $uploadsDir . DIRECTORY_SEPARATOR . $file;
        if (is_file($filePath)) {
            if (unlink($filePath)) {
                echo "<li style='color: red;'>Deleted: $file (Orphaned)</li>";
                $deletedCount++;
            } else {
                echo "<li style='color: orange;'>Failed to delete: $file</li>";
            }
        }
    } else {
        // echo "<li style='color: green;'>Kept: $file</li>";
        $keptCount++;
    }
}

echo "</ul>";
echo "<h3>Summary</h3>";
echo "<p>Deleted: $deletedCount files</p>";
echo "<p>Kept: $keptCount files</p>";
?>
