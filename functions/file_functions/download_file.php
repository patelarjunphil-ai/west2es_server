<?php
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['file'])) {
    // Define the base directory for allowed file access
    $allowedBaseDirectory = realpath($_SERVER['DOCUMENT_ROOT'] . '/west2es/uploads');
    $filePath = $_GET['file'];

    // Handle paths starting with /
    $docRoot = $_SERVER['DOCUMENT_ROOT'];
    $candidates = [];

    if (strpos($filePath, '/') === 0) {
        // If path starts with /west2es/, treat it as relative to document root
        if (strpos($filePath, '/west2es/') === 0) {
            $candidates[] = $docRoot . $filePath;
        } else {
            // Otherwise, assume it's relative to project root and prepend /west2es
            $candidates[] = $docRoot . '/west2es' . $filePath;
        }
    } else {
        // Relative path candidates
        $candidates[] = $docRoot . '/west2es/' . $filePath;
        $candidates[] = $docRoot . '/west2es/uploads/' . $filePath;
    }

    // Try to resolve the real path from candidates
    $realPath = false;
    foreach ($candidates as $candidate) {
        if (file_exists($candidate)) {
            $realPath = realpath($candidate);
            break;
        }
    }

    // Validate the resolved path
    // 1. Check if the file exists ($realPath is not false)
    // 2. Check if the file's path starts with the allowed directory path
    if ($realPath && strpos($realPath, $allowedBaseDirectory) === 0) {
        // Serve the file for download
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($realPath) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($realPath));
        ob_clean(); // Clean (erase) the output buffer
        flush(); // Flush the system output buffer
        readfile($realPath);
        exit;
    } else {
        // Forbidden access or file does not exist
        http_response_code(403);
        echo "Error 403: Access denied or file not found.";
    }
} else {
    // Invalid request
    http_response_code(400);
    echo "Invalid request.";
}
?>
