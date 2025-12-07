<?php
/**
 * Edit Filename Handler
 * Handles updating filenames in the database
 */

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required parameters
        if (!isset($_POST['file_id']) || !isset($_POST['filename'])) {
            echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
            exit;
        }
        $fileId = filter_var($_POST['file_id'], FILTER_SANITIZE_NUMBER_INT);
        $newLabel = trim($_POST['filename']);
        
        // category is optional now, but good for context if needed
        $category = isset($_POST['category']) ? htmlspecialchars($_POST['category'], ENT_QUOTES, 'UTF-8') : '';

        // Validate label
        if (empty($newLabel)) {
            echo json_encode(['status' => 'error', 'message' => 'Label cannot be empty']);
            exit;
        }
        // Start transaction for data consistency
        $pdo->beginTransaction();
        
        try {
            // Update the filename in the unified files table
            $stmt = $pdo->prepare("UPDATE files SET filename = ? WHERE id = ?");
            if (!$stmt->execute([$newLabel, $fileId])) {
                throw new Exception('Failed to update label in files table');
            }
            
            // We don't need to update master_files anymore as files table is the master.
            // And we don't update file_versions because those are historical records of filenames at upload time (presumably).
            
            // Commit transaction
            $pdo->commit();
            
            echo json_encode(['status' => 'success', 'message' => 'Label updated successfully']);
            
        } catch (Exception $e) {
            // Rollback on error
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Failed to update label: ' . $e->getMessage()]);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'An error occurred: ' . $e->getMessage()]);
    }
    exit;
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?> 