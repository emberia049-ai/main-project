<?php

$pdo = new PDO('mysql:host=127.0.0.1;dbname=bighouz_test', 'root', '');

// Check columns in order_details table
$stmt = $pdo->query('SHOW COLUMNS FROM order_details');
$columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "Columns in order_details:\n";
foreach ($columns as $col) {
    echo "  - $col\n";
}