<?php
require 'src/includes/db.php';
$query = "SELECT p.*, c.name as category_name, 
  AVG(r.rating) as avg_rating, 
  COUNT(r.rating) as rating_count
  FROM products p 
  LEFT JOIN categories c ON p.category_id = c.id 
  LEFT JOIN ratings r ON p.id = r.product_id
  WHERE p.in_stock = 1 GROUP BY p.id";
$stmt = db()->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($products as $p) {
    echo "ID: [" . $p['id'] . "] NAME: [" . $p['name'] . "]\n";
}
