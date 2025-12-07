<?php
// Ensure that file_path is provided in the URL
if (isset($_GET['file_path'])) {
    $filePath = $_GET['file_path'];

    // Handle paths starting with /
    $fileAbsolutePath = '';
    if (strpos($filePath, '/') === 0) {
        // If path starts with /west2es/, treat it as relative to document root
        if (strpos($filePath, '/west2es/') === 0) {
            $fileAbsolutePath = $_SERVER['DOCUMENT_ROOT'] . $filePath;
        } else {
            // Otherwise, assume it's relative to project root and prepend /west2es
            $fileAbsolutePath = $_SERVER['DOCUMENT_ROOT'] . '/west2es' . $filePath;
        }
    } else {
        // If no leading slash, assume it is relative to project root
        // Check if it starts with west2es
        if (strpos($filePath, 'west2es/') === 0) {
             $fileAbsolutePath = $_SERVER['DOCUMENT_ROOT'] . '/' . $filePath;
        } else {
             $fileAbsolutePath = $_SERVER['DOCUMENT_ROOT'] . '/west2es/' . $filePath;
        }
    }

    // Check if the file exists
    if (!file_exists($fileAbsolutePath)) {
        die('<div class="alert alert-warning text-center" role="alert">File not found on the server.</div>');
    }

    // Set headers to force download
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
    header('Content-Length: ' . filesize($fileAbsolutePath));
    header('Pragma: no-cache');
    header('Cache-Control: private, must-revalidate');
    header('Expires: 0');

    // Read the file and send it to the output buffer
    readfile($fileAbsolutePath);
    exit;
} else {
    die('<div class="alert alert-warning text-center" role="alert">File path not provided.</div>');
}
