<?php
require_once __DIR__ . '/src/includes/db.php';
require_once __DIR__ . '/src/includes/helpers.php';

try {
    $db = db();
    echo "Starting migration...\n";

    // 1. Create categories table if not exists
    $db->exec("CREATE TABLE IF NOT EXISTS categories (
        id CHAR(36) PRIMARY KEY,
        name VARCHAR(255) UNIQUE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Categories table created/verified.\n";

    // 2. Add category_id to products if not exists
    $stmt = $db->query("DESC products");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('category_id', $columns)) {
        $db->exec("ALTER TABLE products ADD COLUMN category_id CHAR(36) AFTER images");
        echo "Added category_id column to products.\n";
    }

    // 3. Migrate data: Create a global 'General' category if none exists and map products
    $stmt_cat = $db->prepare("SELECT id FROM categories WHERE name = 'General' LIMIT 1");
    $stmt_cat->execute();
    $cat_id = $stmt_cat->fetchColumn();

    if (!$cat_id) {
        $cat_id = uuidv4();
        $db->prepare("INSERT INTO categories (id, name) VALUES (?, 'General')")->execute([$cat_id]);
        echo "Created global 'General' category.\n";
    }

    // Update all products that have NULL category_id
    $db->prepare("UPDATE products SET category_id = ? WHERE (category_id IS NULL OR category_id = '')")
       ->execute([$cat_id]);
    echo "Data migration complete.\n";

    // 4. Drop old category column if it exists
    if (in_array('category', $columns)) {
        // $db->exec("ALTER TABLE products DROP COLUMN category"); // Keeping it for now to be safe, or rename
        $db->exec("ALTER TABLE products CHANGE COLUMN category category_old VARCHAR(100)");
        echo "Renamed old category column to category_old.\n";
    }

    echo "Migration finished successfully!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
