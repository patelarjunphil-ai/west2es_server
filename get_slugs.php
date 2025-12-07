<?php
require_once 'functions/db_connection.php';

try {
    $stmt = $pdo->query("SELECT DISTINCT category_slug FROM files");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['category_slug'] . "\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
