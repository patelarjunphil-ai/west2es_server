<?php
require_once 'functions/db_connection.php';

try {
    $stmt = $pdo->query("DESCRIBE files");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($columns);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
