<?php
ob_start();

require_once 'db_connection.php';

// Clear potential warnings
ob_clean();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['table']) && isset($_GET['id'])) {
    $table = $_GET['table'];
    $id = $_GET['id'];

    // Whitelist allowed tables to prevent SQL injection
    $allowed_tables = [
        'admin_files',
        'aeld_files',
        'cild_files',
        'if_proposals_files',
        'if_completed_files',
        'lulr_files',
        'rp_completed_berf_files',
        'rp_completed_nonberf_files',
        'rp_proposal_berf_files',
        'rp_proposal_nonberf_files',
        't_lr_files',
        't_pp_files',
        't_rs_files'
    ];

    if (!in_array($table, $allowed_tables)) {
         echo json_encode(['status' => 'error', 'message' => 'Invalid table specified.']);
         ob_end_flush();
         exit;
    }

    try {
        // Fetch file details
        // Table name is now safe to interpolate
        $stmt = $pdo->prepare("SELECT id, filename FROM $table WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $file = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$file) {
            echo json_encode(['status' => 'error', 'message' => 'File not found.']);
            ob_end_flush();
            exit;
        }

        // Fetch revisions
        // We assume the version table is always {$table}_versions
        $revisionsTable = $table . '_versions';
        
        // Verify revisions table exists implicitly by catching the exception or strict checking
        // But for perfromance we trust the convention if table is whitelisted.
        
        $stmt = $pdo->prepare("SELECT id, version_no, filename, file_path, datetime, file_size, file_id,download_path 
                                FROM $revisionsTable WHERE file_id = :id ORDER BY version_no DESC");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Add table_name to each revision
        foreach ($revisions as &$revision) {
            $revision['table_name'] = $revisionsTable;
        }

        // Ensure the response matches the expected structure
        echo json_encode([
            'status' => 'success', 
            'data' => [
                'file' => $file, 
                'revisions' => $revisions 
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method or missing parameters.']);
}

ob_end_flush();
?>
