<?php
// Fix the path to work from different locations
$dbPath = __DIR__ . '/../db_connection.php';
if (file_exists($dbPath)) {
    require_once $dbPath;
} else {
    // Try alternative path
    require_once __DIR__ . '/../../functions/db_connection.php';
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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Validate required parameters
    if (!isset($_GET['file_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'File ID is required']);
        exit;
    }

    // Sanitize and validate inputs
    $fileId = filter_var($_GET['file_id'], FILTER_SANITIZE_NUMBER_INT);
    
    // category is optional now, but good for context if needed
    $category = isset($_GET['category']) ? htmlspecialchars($_GET['category'], ENT_QUOTES, 'UTF-8') : '';

    // Validate file ID
    if (!$fileId || $fileId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid file ID']);
        exit;
    }
    
    try {
        // Verify the file exists in the unified files table
        $stmtCheckFile = $pdo->prepare("SELECT id FROM files WHERE id = :file_id");
        $stmtCheckFile->bindParam(':file_id', $fileId, PDO::PARAM_INT);
        $stmtCheckFile->execute();
        
        if (!$stmtCheckFile->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'File not found']);
            exit;
        }

        // Fetch revisions from the unified file_versions table
        $stmt = $pdo->prepare("SELECT id, filename, version_no, file_id, created_at as datetime, file_size, file_path 
                               FROM file_versions 
                               WHERE file_id = :file_id 
                               ORDER BY version_no DESC");
        $stmt->bindParam(':file_id', $fileId, PDO::PARAM_INT);
        $stmt->execute();
        $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($revisions) {
            // Validate file paths exist and construct file_path
            foreach ($revisions as &$revision) {
                // If file_path is empty (which shouldn't happen), construct it
                if (empty($revision['file_path']) && !empty($category)) {
                     $revision['file_path'] = "uploads/files/{$category}/{$revision['filename']}";
                }
                
                // Check physical existence (optional, but good for UI feedback)
                // We need to handle relative paths stored in DB
                $physicalPath = '';
                if (strpos($revision['file_path'], '/') === 0) {
                     $physicalPath = $_SERVER['DOCUMENT_ROOT'] . $revision['file_path'];
                } else {
                     $physicalPath = $_SERVER['DOCUMENT_ROOT'] . '/west2es/' . $revision['file_path'];
                }
                
                $revision['file_exists'] = file_exists($physicalPath);
                
                // Format datetime for better readability
                if ($revision['datetime']) {
                    $revision['formatted_datetime'] = date('F j, Y, h:i A', strtotime($revision['datetime']));
                }
            }

            echo json_encode([
                'status' => 'success', 
                'data' => $revisions,
                'total_revisions' => count($revisions)
            ]);
        } else {
            echo json_encode([
                'status' => 'success', 
                'data' => [],
                'message' => 'No revisions found for this file',
                'total_revisions' => 0
            ]);
        }
    } catch (Exception $e) {
        error_log("Error in fetch_file_revisions.php: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>
