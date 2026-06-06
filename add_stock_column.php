<?php
// add_stock_column.php
require_once __DIR__ . '/src/includes/db.php';

try {
    $conn = db();
    $conn->exec("ALTER TABLE products ADD COLUMN stock_count INT DEFAULT 0");
    echo "Column 'stock_count' added successfully to 'products' table.\n";
} catch (PDOException $e) {
    if ($e->getCode() == '42S21') {
        echo "Column 'stock_count' already exists.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
