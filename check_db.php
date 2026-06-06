<?php
require_once __DIR__ . '/src/includes/db.php';
try {
    $stmt = db()->query("DESC products");
    $columns = $stmt->fetchAll();
    echo json_encode($columns, JSON_PRETTY_PRINT);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
