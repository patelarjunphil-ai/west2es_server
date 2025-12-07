<?php
require_once 'functions/db_connection.php';

try {
    $stmt = $pdo->query("DESCRIBE files");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . "\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
