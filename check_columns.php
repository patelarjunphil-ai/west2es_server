<?php
require_once 'functions/db_connection.php';

try {
    $stmt = $pdo->query("SELECT category FROM files LIMIT 1");
    echo "Column 'category' exists.";
} catch (PDOException $e) {
    echo "Column 'category' does NOT exist. Error: " . $e->getMessage();
}

echo "\n";

try {
    $stmt = $pdo->query("SELECT table1 FROM files LIMIT 1");
    echo "Column 'table1' exists.";
} catch (PDOException $e) {
    echo "Column 'table1' does NOT exist. Error: " . $e->getMessage();
}
?>
