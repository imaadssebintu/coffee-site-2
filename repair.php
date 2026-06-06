<?php
require 'src/includes/db.php';
require 'src/includes/helpers.php';

$db = db();
$stmt = $db->query("SELECT id FROM products WHERE id = ''");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$updated = 0;
foreach($rows as $r) {
    if ($r['id'] === '') {
        $nid = uuidv4();
        $update = $db->prepare("UPDATE products SET id = ? WHERE id = '' LIMIT 1");
        $update->execute([$nid]);
        $updated++;
    }
}
echo "Repaired $updated products with empty IDs.\n";
