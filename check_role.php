<?php
// check_role.php
require_once __DIR__ . '/src/includes/db.php';

try {
    $email = 'ssebintuimaad@gmail.com';
    $stmt = db()->prepare("SELECT name, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        echo "User: " . $user['name'] . "\n";
        echo "Role: " . $user['role'] . "\n";
    } else {
        echo "User not found with email: $email\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
