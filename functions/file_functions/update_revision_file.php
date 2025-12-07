<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);


require_once '../db_connection.php';
require_once '../notification_helper.php';
require_once '../file_operations.php';
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate required parameters
    if (!isset($_POST['revision_id']) || !isset($_FILES['file']) || !isset($_POST['version_no'])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
        exit;
    }

    // Sanitize and validate inputs
    $revisionId = filter_var($_POST['revision_id'], FILTER_SANITIZE_NUMBER_INT);
    $version_no = filter_var($_POST['version_no'], FILTER_SANITIZE_NUMBER_INT);
    
    // category is optional now, but good for context if needed
    $category = isset($_POST['category']) ? htmlspecialchars($_POST['category'], ENT_QUOTES, 'UTF-8') : '';

    // Validate revision ID
    if (!$revisionId || $revisionId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid revision ID']);
        exit;
    }

    // Validate version number
    if (!$version_no || $version_no <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid version number']);
        exit;
    }

    // Handle file upload
    $file = $_FILES['file'];
    
    // Validate file upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
        ];
        $errorMessage = isset($uploadErrors[$file['error']]) ? $uploadErrors[$file['error']] : 'Unknown upload error';
        echo json_encode(['status' => 'error', 'message' => $errorMessage]);
        exit;
    }

    // Validate file size (10MB limit)
    $maxFileSize = 10 * 1024 * 1024; // 10MB in bytes
    if ($file['size'] > $maxFileSize) {
        echo json_encode(['status' => 'error', 'message' => 'File size exceeds 10MB limit']);
        exit;
    }

    // Validate file type
    $allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'];
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, $allowedExtensions)) {
        echo json_encode(['status' => 'error', 'message' => 'File type not allowed. Allowed types: ' . implode(', ', $allowedExtensions)]);
        exit;
    }

    try {
        // Start transaction
        $pdo->beginTransaction();

        // Verify the revision exists in file_versions
        $stmtCheckRevision = $pdo->prepare("SELECT id, file_path, filename FROM file_versions WHERE id = :revision_id AND version_no = :version_no");
        $stmtCheckRevision->bindParam(':revision_id', $revisionId, PDO::PARAM_INT);
        $stmtCheckRevision->bindParam(':version_no', $version_no, PDO::PARAM_INT);
        $stmtCheckRevision->execute();
        $existingRevision = $stmtCheckRevision->fetch(PDO::FETCH_ASSOC);

        if (!$existingRevision) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Revision not found']);
            exit;
        }

        // Determine upload directory
        // If category is provided, use it. Otherwise try to deduce from existing path.
        $uploadDir = '';
        if (!empty($category)) {
             $uploadDir = '../../uploads/files/' . $category . '/';
        } else {
             // Deduce from existing path
             $existingPath = $existingRevision['file_path'];
             $dir = dirname($existingPath);
             // Normalize path
             $dir = ltrim($dir, '/');
             $dir = preg_replace('/^west2es\//', '', $dir); // Remove legacy prefix if present
             
             // If path starts with uploads/, prepend ../../
             if (strpos($dir, 'uploads/') === 0) {
                 $uploadDir = '../../' . $dir . '/';
             } else {
                 // Fallback
                 $uploadDir = '../../uploads/files/unknown/';
             }
        }
        
        $fileName = basename($file['name']);
        
        // Construct new relative path for DB
        // We want something like uploads/files/category/filename
        // Remove ../../ from uploadDir
        $relativePath = str_replace('../../', '', $uploadDir) . $fileName;
        // Ensure it doesn't start with / if we want relative paths, or does if we want absolute.
        // The DB seems to have mixed paths, but let's stick to what we found.
        // If existing path started with /, keep it consistent?
        if (strpos($existingRevision['file_path'], '/') === 0) {
             $relativePath = '/' . $relativePath;
        }

        // Check for duplicates?
        // If we are replacing the file, we are overwriting the content of THIS revision.
        // But if the filename changes, we should check if another revision/file has this filename?
        // The old code checked master_files.
        // Here we just check if we are overwriting another file physically?
        
        // Ensure upload directory exists
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Failed to create upload directory']);
                exit;
            }
        }

        // Delete the existing file if it exists
        $oldFilePath = '';
        if (strpos($existingRevision['file_path'], '/') === 0) {
             $oldFilePath = $_SERVER['DOCUMENT_ROOT'] . $existingRevision['file_path'];
        } else {
             $oldFilePath = $_SERVER['DOCUMENT_ROOT'] . '/west2es/' . $existingRevision['file_path'];
        }
        
        // Also try relative path from script
        if (!file_exists($oldFilePath)) {
             $oldFilePath = $uploadDir . $existingRevision['filename'];
        }

        if (file_exists($oldFilePath)) {
            if (!unlink($oldFilePath)) {
                error_log("Failed to delete old file: " . $oldFilePath);
            }
        }

        // Move the new file to the uploads directory
        $newFilePath = $uploadDir . $fileName;
        if (!move_uploaded_file($file['tmp_name'], $newFilePath)) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Failed to upload file']);
            exit;
        }

        // Calculate file size
        $fileSizeInBytes = filesize($newFilePath);
        if ($fileSizeInBytes === false) {
            $pdo->rollBack();
            // Clean up uploaded file
            if (file_exists($newFilePath)) {
                unlink($newFilePath);
            }
            echo json_encode(['status' => 'error', 'message' => 'Failed to get file size']);
            exit;
        }

        if ($fileSizeInBytes < 1024) {
            $fileSize = $fileSizeInBytes . ' Bytes';
        } elseif ($fileSizeInBytes < 1024 * 1024) {
            $fileSize = round($fileSizeInBytes / 1024, 2) . ' KB';
        } else {
            $fileSize = round($fileSizeInBytes / (1024 * 1024), 2) . ' MB';
        }

        // Update the revision in the unified file_versions table
        $stmt = $pdo->prepare("UPDATE file_versions 
                               SET file_path = :file_path, filename = :filename, created_at = NOW(), file_size = :file_size 
                               WHERE id = :revision_id AND version_no = :version_no");
        $stmt->bindParam(':file_path', $relativePath, PDO::PARAM_STR);
        $stmt->bindParam(':filename', $fileName, PDO::PARAM_STR);
        $stmt->bindParam(':file_size', $fileSize, PDO::PARAM_STR);
        $stmt->bindParam(':revision_id', $revisionId, PDO::PARAM_INT);
        $stmt->bindParam(':version_no', $version_no, PDO::PARAM_INT);
        
        if (!$stmt->execute()) {
            $pdo->rollBack();
            // Clean up uploaded file
            if (file_exists($newFilePath)) {
                unlink($newFilePath);
            }
            echo json_encode(['status' => 'error', 'message' => 'Failed to update revision in versions table']);
            exit;
        }

        // We don't update master_files anymore.

        // Log notification
        $userId = $_SESSION['user_id'];
        $role = $_SESSION['user_role'];
        try {
            logNotification($userId, $role, 'replace', "Replaced file with filename: $fileName, Version: $version_no");
        } catch (Exception $e) {
            error_log("Notification logging failed: " . $e->getMessage());
        }

        // Commit transaction
        $pdo->commit();

        echo json_encode(['status' => 'success', 'message' => 'Revision updated successfully']);

    } catch (Exception $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        // Clean up uploaded file if it exists
        if (isset($newFilePath) && file_exists($newFilePath)) {
            unlink($newFilePath);
        }
        
        error_log("Error in update_revision_file.php: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>
