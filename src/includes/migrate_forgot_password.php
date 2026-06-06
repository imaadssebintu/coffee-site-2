<?php
require_once __DIR__ . '/db.php';

try {
    $db = db();
    echo "Starting forgot password migration...\n";

    // Add reset_token and reset_token_expires_at to users table
    $stmt = $db->query("DESC users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('reset_token', $columns)) {
        $db->exec("ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) NULL AFTER image");
        echo "Added reset_token column to users.\n";
    }

    if (!in_array('reset_token_expires_at', $columns)) {
        $db->exec("ALTER TABLE users ADD COLUMN reset_token_expires_at DATETIME NULL AFTER reset_token");
        echo "Added reset_token_expires_at column to users.\n";
    }

    echo "Forgot password migration finished successfully!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
