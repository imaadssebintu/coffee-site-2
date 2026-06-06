<?php
/**
 * create_admin.php
 * One-time script to create the initial admin user.
 * 
 * Usage: Run this script once via CLI (php create_admin.php) or access it via browser.
 * IMPORTANT: Delete this file after successful execution for security.
 */

require_once __DIR__ . '/src/includes/helpers.php';
loadEnv(__DIR__ . '/.env');
require_once __DIR__ . '/src/includes/db.php';

// Admin Details
$name = "imaad";
$username = "imaad";
$email = "imaad.ssebintu@gmail.com";
$password = "Ertdfgx@0";
$role = "ADMIN";
$phone = "+256700000000";

try {
    $conn = db();
    
    // Check if user already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $username]);
    $existingUser = $stmt->fetch();
    
    if ($existingUser) {
        // If it exists, let's update it instead of failing, just in case
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, password = ?, role = ? WHERE id = ?");
        $stmt->execute([$name, $email, $phone, $hashedPassword, $role, $existingUser['id']]);
        echo "Successfully updated existing admin user credentials!\n";
    } else {
        // Create new user with UUID v4 and hashed password
        $id = uuidv4();
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (id, name, username, email, phone, password, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id, $name, $username, $email, $phone, $hashedPassword, $role]);
        echo "Successfully created NEW admin user!\n";
    }

    echo "----------------------------\n";
    echo "LOGIN DETAILS:\n";
    echo "Email: $email\n";
    echo "Password: $password\n";
    echo "Role: $role\n";
    echo "----------------------------\n";
    echo "ACTION REQUIRED: Run the docker commands again to update and execute this script.\n";

} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "\n";
}
