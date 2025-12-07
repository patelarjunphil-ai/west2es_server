<?php
/**
 * Rename Revision File Handler
 * Handles renaming revision files
 */

// Fix the path to work from different locations
$dbPath = __DIR__ . '/../db_connection.php';
if (file_exists($dbPath)) {
    require_once $dbPath;
} else {
    // Try alternative path
    require_once __DIR__ . '/../../functions/db_connection.php';
}

// Fix the notification helper path
$notificationPath = __DIR__ . '/../notification_helper.php';
if (file_exists($notificationPath)) {
    require_once $notificationPath;
} else {
    // Try alternative path
    require_once __DIR__ . '/../../functions/notification_helper.php';
}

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
    try {
        // Validate required parameters
        if (!isset($_POST['revision_id']) || !isset($_POST['new_filename'])) {
            echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
            exit;
        }

        // Debug: Log received data
        error_log("Rename revision received data: " . print_r($_POST, true));
        
        // Sanitize and validate inputs
        $revisionId = filter_var($_POST['revision_id'], FILTER_SANITIZE_NUMBER_INT);
        $newFilename = trim($_POST['new_filename']);
        
        // category is optional now, but good for context if needed
        $category = isset($_POST['category']) ? htmlspecialchars($_POST['category'], ENT_QUOTES, 'UTF-8') : '';
        
        // Debug: Log sanitized data
        error_log("Sanitized data - revisionId: $revisionId, newFilename: $newFilename");

        // Validate revision ID
        if (!$revisionId || $revisionId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid revision ID']);
            exit;
        }

        // Get the current revision info from file_versions
        $stmt = $pdo->prepare("SELECT filename, file_path FROM file_versions WHERE id = :revision_id");
        $stmt->bindParam(':revision_id', $revisionId, PDO::PARAM_INT);
        $stmt->execute();
        $revision = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$revision) {
            echo json_encode(['status' => 'error', 'message' => 'Revision not found.']);
            exit;
        }
        $currentFileName = $revision['filename'];
        $currentFilePath = $revision['file_path'];

        // Automatically append the original extension if missing
        $originalExtension = pathinfo($currentFileName, PATHINFO_EXTENSION);
        $newExtension = pathinfo($newFilename, PATHINFO_EXTENSION);
        if (empty($newExtension) && !empty($originalExtension)) {
            $newFilename .= '.' . $originalExtension;
        }

        // Automatically convert all spaces (including multiple spaces) to underscores
        $newFilename = preg_replace('/\s+/', '_', $newFilename);

        // Validate new filename (must not be empty, must have extension)
        $newFilename = trim($newFilename);
        if (empty($newFilename)) {
            echo json_encode(['status' => 'error', 'message' => 'Filename cannot be empty.']);
            exit;
        }
        if (!preg_match('/\.[a-zA-Z0-9]+$/', $newFilename)) {
            echo json_encode(['status' => 'error', 'message' => 'Filename must have a valid extension.']);
            exit;
        }

        // Check for duplicate filename in the revision table (for this file?)
        // Actually, we should check if the file physically exists in the target folder to avoid overwrite.
        // We need to know the folder.
        // If category is provided, use it. If not, try to deduce from currentFilePath.
        
        $uploadDir = '';
        if (!empty($category)) {
            $uploadDir = 'uploads/files/' . $category . '/';
        } else {
            // Try to extract from currentFilePath
            $dir = dirname($currentFilePath);
            // If currentFilePath starts with /, remove it
            $dir = ltrim($dir, '/');
            // If it starts with west2es/, remove it (legacy)
            $dir = preg_replace('/^west2es\//', '', $dir);
            $uploadDir = $dir . '/';
        }
        
        // Construct physical paths
        // We need to handle relative paths carefully.
        // Assuming uploadDir is relative to web root (e.g. uploads/files/admin_files/)
        
        $physicalOldPath = '';
        if (strpos($currentFilePath, '/') === 0) {
             $physicalOldPath = $_SERVER['DOCUMENT_ROOT'] . $currentFilePath;
        } else {
             $physicalOldPath = $_SERVER['DOCUMENT_ROOT'] . '/west2es/' . $currentFilePath;
        }
        
        // If physicalOldPath doesn't exist, try constructing it from uploadDir
        if (!file_exists($physicalOldPath)) {
             $physicalOldPath = $_SERVER['DOCUMENT_ROOT'] . '/west2es/' . $uploadDir . $currentFileName;
        }

        $physicalNewPath = dirname($physicalOldPath) . '/' . $newFilename;

        // Check if new file already exists
        if (file_exists($physicalNewPath)) {
            echo json_encode(['status' => 'error', 'message' => 'A file with this name already exists.']);
            exit;
        }

        $fileRenameWarning = '';
        if (file_exists($physicalOldPath)) {
            if (!rename($physicalOldPath, $physicalNewPath)) {
                echo json_encode(['status' => 'error', 'message' => 'Failed to rename file on server.']);
                exit;
            }
        } else {
            $fileRenameWarning = 'Physical file was not found, but the database was updated.';
        }

        // Build the new file path
        // We should try to keep the same path structure as before
        $newFilePath = dirname($currentFilePath) . '/' . $newFilename;
        
        // Update the database
        $stmt = $pdo->prepare("UPDATE file_versions SET filename = :new_filename, file_path = :file_path WHERE id = :revision_id");
        $stmt->bindParam(':new_filename', $newFilename, PDO::PARAM_STR);
        $stmt->bindParam(':file_path', $newFilePath, PDO::PARAM_STR);
        $stmt->bindParam(':revision_id', $revisionId, PDO::PARAM_INT);
        if (!$stmt->execute()) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update database.']);
            exit;
        }

        // We don't update master_files anymore.

        $successMessage = "Revision file renamed successfully from '$currentFileName' to '$newFilename'";
        if ($fileRenameWarning) {
            $successMessage .= ' (Warning: ' . $fileRenameWarning . ')';
        }
        echo json_encode([
            'status' => 'success',
            'message' => $successMessage
        ]);

    } catch (Exception $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Rename revision file error: " . $e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => 'An error occurred while renaming the file: ' . $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?> 