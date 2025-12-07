<?php
require_once 'functions/db_connection.php';

$email = 'admin@test.com';
$commonPasswords = ['admin123', 'password123', 'admin', '123456', 'password'];

try {
    $stmt = $pdo->prepare("SELECT password FROM user_data WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $hash = $user['password'];
        echo "Checking password for $email...\n";
        
        $found = false;
        foreach ($commonPasswords as $password) {
            if (password_verify($password, $hash)) {
                echo "SUCCESS: The password is '$password'\n";
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            echo "FAILURE: The password does not match any of the common passwords: " . implode(', ', $commonPasswords) . "\n";
            echo "You may need to reset it.\n";
        }
    } else {
        echo "User not found.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
