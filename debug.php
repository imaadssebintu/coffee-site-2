<?php
require 'src/includes/db.php';
$stmt = db()->query("
    SELECT * FROM products
");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

