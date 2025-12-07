<?php
ob_start();
error_reporting(0);
ini_set('display_errors', 0);
require_once 'db_connection.php';

try {
    $stmt = $pdo->prepare("SELECT id_no, deped_id_no, last_name, first_name, middle_name, email FROM user_data WHERE status = 'pending'");
    $stmt->execute();
    $pendingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ob_end_clean(); // Clean buffer and turn off buffering
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'data' => $pendingUsers]);
    exit;
} catch (PDOException $e) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Failed to fetch pending users: ' . $e->getMessage()]);
    exit;
}
?>
