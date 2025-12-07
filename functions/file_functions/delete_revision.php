<?php
require_once '../db_connection.php';
require_once '../notification_helper.php';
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
    if (!isset($_POST['file_id']) || !isset($_POST['file_version'])) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
        exit;
    }

    // Sanitize and validate inputs
    $file_id = filter_var($_POST['file_id'], FILTER_SANITIZE_NUMBER_INT);
    $fileVersion = filter_var($_POST['file_version'], FILTER_SANITIZE_NUMBER_INT);
    
    // category is optional now, but good for context if needed
    $category = isset($_POST['category']) ? htmlspecialchars($_POST['category'], ENT_QUOTES, 'UTF-8') : '';

    // Validate file ID
    if (!$file_id || $file_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid file ID']);
        exit;
    }

    // Validate version number
    if (!$fileVersion || $fileVersion <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid version number']);
        exit;
    }

    try {
        // Start transaction
        $pdo->beginTransaction();

        // Verify the revision exists and get file information from file_versions
        $stmt = $pdo->prepare("SELECT id, filename, file_path FROM file_versions WHERE file_id = :file_id AND version_no = :fileVersion");
        $stmt->bindParam(':file_id', $file_id, PDO::PARAM_INT);
        $stmt->bindParam(':fileVersion', $fileVersion, PDO::PARAM_INT);
        $stmt->execute();
        $revision = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$revision) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Revision not found']);
            exit;
        }

        // Check if this is the latest version (only allow deletion of latest version)
        $stmtLatest = $pdo->prepare("SELECT MAX(version_no) as max_version FROM file_versions WHERE file_id = :file_id");
        $stmtLatest->bindParam(':file_id', $file_id, PDO::PARAM_INT);
        $stmtLatest->execute();
        $latestVersion = $stmtLatest->fetch(PDO::FETCH_ASSOC)['max_version'];

        if ($fileVersion != $latestVersion) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Only the latest version can be deleted']);
            exit;
        }

        // Check if this is version 1 (original file - should not be deleted via delete_revision, use delete_file instead)
        if ($fileVersion == 1) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Cannot delete the original file (version 1). Use "Delete File" to remove the entire file.']);
            exit;
        }

        // Delete the physical file - try multiple possible paths
        $filePath = $revision['file_path'];
        
        $fsPath = '';
        if (strpos($filePath, '/') === 0) {
             $fsPath = '../../' . ltrim($filePath, '/');
        } else {
             $fsPath = '../../' . $filePath;
        }

        $possiblePaths = [
            $fsPath,
            '../../uploads/files/' . $category . '/' . $revision['filename'],
            '../' . $filePath
        ];
        
        $fileDeleted = false;
        foreach ($possiblePaths as $physicalFilePath) {
            if (file_exists($physicalFilePath) && is_file($physicalFilePath)) {
                if (unlink($physicalFilePath)) {
                    $fileDeleted = true;
                    error_log("Successfully deleted revision file: $physicalFilePath");
                    break;
                } else {
                    error_log("Failed to delete revision file: $physicalFilePath");
                }
            }
        }
        
        if (!$fileDeleted) {
            error_log("Could not find or delete revision file: " . $revision['filename']);
            // Continue with database deletion even if physical file deletion fails
        }

        // Delete from the versions table
        $stmtDeleteVersion = $pdo->prepare("DELETE FROM file_versions WHERE file_id = :file_id AND version_no = :fileVersion");
        $stmtDeleteVersion->bindParam(':file_id', $file_id, PDO::PARAM_INT);
        $stmtDeleteVersion->bindParam(':fileVersion', $fileVersion, PDO::PARAM_INT);
        
        if (!$stmtDeleteVersion->execute()) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete revision from versions table']);
            exit;
        }

        // Log notification
        $userId = $_SESSION['user_id'];
        $role = $_SESSION['user_role'];
        try {
            logNotification($userId, $role, 'delete', "Deleted revision: {$revision['filename']}, Version: $fileVersion, File ID: $file_id");
        } catch (Exception $e) {
            error_log("Notification logging failed: " . $e->getMessage());
        }

        // Commit transaction
        $pdo->commit();

        echo json_encode([
            'status' => 'success', 
            'message' => "Revision '{$revision['filename']}' (Version $fileVersion) deleted successfully"
        ]);

    } catch (Exception $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        error_log("Error in delete_revision.php: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'An error occurred while deleting the revision: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>
