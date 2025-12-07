<?php
// Start output buffering to capture any unwanted output (like warnings)
ob_start();

session_start();

require_once 'db_connection.php';

// Clear any output buffered so far (including potential warnings from includes)
ob_clean();

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    ob_end_flush();
    exit;
}

try {
    // Query to fetch faculty data
    $stmt = $pdo->prepare("
        SELECT id_no, deped_id_no, last_name, first_name, middle_name, status, email, photo 
        FROM user_data 
        WHERE role = 'faculty'
        ORDER BY last_name ASC
    ");
    $stmt->execute();

    $faculty = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['status' => 'success', 'data' => $faculty]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to fetch faculty: ' . $e->getMessage()]);
}

// Flush the output buffer
ob_end_flush();
?>
