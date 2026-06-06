<?php
require_once __DIR__ . '/db.php';

try {
    $db = db();
    echo "Starting guest checkout migration...\n";

    // 1. Make user_id nullable in addresses table
    $db->exec("ALTER TABLE addresses MODIFY user_id CHAR(36) NULL");
    echo "Made user_id nullable in addresses table.\n";

    // 2. Make user_id nullable in orders table
    $db->exec("ALTER TABLE orders MODIFY user_id CHAR(36) NULL");
    echo "Made user_id nullable in orders table.\n";

    echo "Guest checkout migration finished successfully!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
