<?php
require_once '../db_connection.php';
require_once '../notification_helper.php';

$response = ['status' => 'error', 'message' => 'Invalid request'];

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ensure file_id is provided
    if (isset($_POST['file_id']) && is_numeric($_POST['file_id'])) {
        $file_id = intval($_POST['file_id']);
        $category = isset($_POST['category']) ? filter_var($_POST['category'], FILTER_SANITIZE_FULL_SPECIAL_CHARS) : '';
        
        try {
            // Start transaction
            $pdo->beginTransaction();

            // Fetch all file versions to get paths for physical deletion
            $stmt = $pdo->prepare("SELECT file_path, filename FROM file_versions WHERE file_id = :file_id");
            $stmt->bindParam(':file_id', $file_id, PDO::PARAM_INT);
            $stmt->execute();
            $versions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Collect filenames for logging
            $fileNames = array_column($versions, 'filename');
            $fileNamesString = implode(', ', array_unique($fileNames));

            // Loop through all revision files and delete them
            foreach ($versions as $version) {
                $filePath = $version['file_path'];
                
                // Handle relative paths if necessary (prepend ../../ or similar if stored path is relative to root)
                // Assuming stored paths are like "uploads/files/..." or "/uploads/files/..."
                // We need to map them to the file system path relative to this script location (functions/file_functions/)
                
                $fsPath = '';
                if (strpos($filePath, '/') === 0) {
                     // Absolute path from web root? e.g. /uploads/...
                     // Map to ../../uploads/...
                     $fsPath = '../../' . ltrim($filePath, '/');
                } else {
                     // Relative path? e.g. uploads/...
                     $fsPath = '../../' . $filePath;
                }

                // Also try the exact path stored if the above fails, or standard variations
                $possiblePaths = [
                    $fsPath,
                    '../../uploads/files/' . $category . '/' . $version['filename'], // Fallback to standard structure
                    '../' . $filePath // If path starts with ../
                ];
                
                $fileDeleted = false;
                foreach ($possiblePaths as $path) {
                    if (file_exists($path) && is_file($path)) {
                        if (unlink($path)) {
                            $fileDeleted = true;
                            break;
                        }
                    }
                }
                
                if (!$fileDeleted) {
                    error_log("Could not find or delete file: " . $version['filename'] . " (Path: $filePath)");
                }
            }
            
            // Delete from files table (Cascade will delete from file_versions)
            $stmt = $pdo->prepare("DELETE FROM files WHERE id = :file_id");
            $stmt->bindParam(':file_id', $file_id, PDO::PARAM_INT);
            $stmt->execute();

            // Commit transaction
            $pdo->commit();


            // Log the notification for file deletion
            $userId = $_SESSION['user_id'] ?? 0; 
            $role = $_SESSION['user_role'] ?? 'unknown';
            try {
                logNotification($userId, $role, 'delete', "Deleted file(s): $fileNamesString (ID: $file_id)");
            } catch (Exception $e) {
                error_log("Notification logging failed: " . $e->getMessage());
            }

            $response['status'] = 'success';
            $response['message'] = 'File and all its revisions deleted successfully.';
        } catch (Exception $e) {
            // Rollback on error
            $pdo->rollBack();
            $response['message'] = 'An error occurred while deleting the file: ' . $e->getMessage();
        }
    } else {
        $response['message'] = 'Invalid file ID.';
    }
}

header('Content-Type: application/json');
echo json_encode($response);
exit;

