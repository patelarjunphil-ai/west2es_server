<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

try {
    $userRole = $_SESSION['user_role'] ?? '';
    $userId = $_SESSION['user_id'];

    if ($userRole === 'admin') {
        // Admin sees all activity EXCEPT 'file_approved' (which is for users)
        $stmt = $pdo->prepare("SELECT id, description, created_at, seen FROM notifications WHERE activity_type != 'file_approved' ORDER BY created_at DESC");
        $stmt->execute();
    } else {
        // Regular users see only their own notifications
        $stmt = $pdo->prepare("SELECT id, description, created_at, seen FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC");
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
    }

    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['status' => 'success', 'data' => $notifications]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to fetch notifications: ' . $e->getMessage()]);
}
?>
