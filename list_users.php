<?php
require_once 'functions/db_connection.php';

try {
    $stmt = $pdo->query("SELECT id_no, first_name, last_name, email, role, status FROM user_data");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($users)) {
        echo "No users found in the database.\n";
    } else {
        echo "Found " . count($users) . " users:\n";
        echo str_pad("ID", 10) . str_pad("Name", 30) . str_pad("Email", 35) . str_pad("Role", 15) . "Status\n";
        echo str_repeat("-", 100) . "\n";
        foreach ($users as $user) {
            $fullName = $user['first_name'] . ' ' . $user['last_name'];
            echo str_pad($user['id_no'], 10) . 
                 str_pad(substr($fullName, 0, 28), 30) . 
                 str_pad(substr($user['email'], 0, 33), 35) . 
                 str_pad($user['role'], 15) . 
                 $user['status'] . "\n";
        }
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
