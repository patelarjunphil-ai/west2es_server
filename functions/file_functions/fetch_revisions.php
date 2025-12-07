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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_GET['file_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'File ID is required.']);
        exit;
    }

    $fileId = filter_var($_GET['file_id'], FILTER_SANITIZE_NUMBER_INT);
    // category is optional now, but good for context if needed
    $category = isset($_GET['category']) ? htmlspecialchars($_GET['category'], ENT_QUOTES, 'UTF-8') : '';

    try {
        // Fetch revisions from the unified file_versions table
        // We select file_path directly from the database
        $stmt = $pdo->prepare("SELECT version_no, filename, created_at as datetime, file_size, file_id, file_path 
                               FROM file_versions 
                               WHERE file_id = :file_id 
                               ORDER BY version_no DESC");
        $stmt->bindParam(':file_id', $fileId, PDO::PARAM_INT);
        $stmt->execute();

        $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($revisions) {
            foreach ($revisions as &$revision) {
                // Ensure file_path is clean (remove leading slashes if inconsistent)
                // But generally, we trust the DB or normalize it.
                // If the DB has absolute paths starting with /, we might want to keep them or trim them depending on how they are used.
                // The frontend uses it in href="../view_pdf.php?file_path=..."
                
                // If file_path is empty (which shouldn't happen), construct it
                if (empty($revision['file_path']) && !empty($category)) {
                     $revision['file_path'] = "uploads/files/{$category}/{$revision['filename']}";
                }
                
                $revision['download_path'] = $revision['file_path'];
            }

            echo json_encode(['status' => 'success', 'data' => $revisions]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'No revisions found for this file.']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>
