<?php
require_once __DIR__ . '/db.php';

try {
    $conn = db();
    
    // 1. Add 'phone' column to users
    $check = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
    if ($check->rowCount() == 0) {
        $conn->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) AFTER email");
        echo "Added 'phone' column to users table.\n";
    }

    // 2. Sync data from stores to users
    // We update users.phone where it is empty, taking from their linked store's contact
    $syncSql = "UPDATE users u 
                JOIN stores s ON u.id = s.user_id 
                SET u.phone = s.contact 
                WHERE u.phone IS NULL OR u.phone = ''";
    $count = $conn->exec($syncSql);
    echo "Synced $count contact numbers from stores to user profiles.\n";

    echo "Migration completed successfully!";
} catch (Exception $e) {
    die("Migration failed: " . $e->getMessage());
}
