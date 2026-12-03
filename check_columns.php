<?php

$pdo = new PDO('mysql:host=127.0.0.1;dbname=bighouz_test', 'root', '');

// Check specific columns in order_details table
$stmt = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='bighouz_test' AND TABLE_NAME='order_details' AND COLUMN_NAME IN ('item_skin', 'item_enc_skin')");
$cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "Checking for item_skin and item_enc_skin columns:\n";
print_r($cols);

// Check columns in payment_intents table
$stmt = $pdo->query('SHOW COLUMNS FROM payment_intents');
$columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "\nColumns in payment_intents:\n";
foreach ($columns as $col) {
    echo "  - $col\n";
}