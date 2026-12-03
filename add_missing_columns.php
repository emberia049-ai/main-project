<?php

// Add missing columns to bighouz_test database

$pdo = new PDO('mysql:host=127.0.0.1;dbname=bighouz_test', 'root', '');

// Add gateway and gateway_reference to payment_intents
$stmt = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='bighouz_test' AND TABLE_NAME='payment_intents' AND COLUMN_NAME='gateway'");
if (!$stmt->fetch()) {
    echo "Adding gateway and gateway_reference to payment_intents...\n";
    $pdo->exec("ALTER TABLE payment_intents ADD COLUMN gateway VARCHAR(50) NULL AFTER method");
    $pdo->exec("ALTER TABLE payment_intents ADD COLUMN gateway_reference VARCHAR(255) NULL AFTER gateway");
    echo "Done!\n";
} else {
    echo "gateway column already exists\n";
}

// Add item_skin and item_enc_skin to order_details
$stmt = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='bighouz_test' AND TABLE_NAME='order_details' AND COLUMN_NAME='item_skin'");
if (!$stmt->fetch()) {
    echo "Adding item_skin and item_enc_skin to order_details...\n";
    $pdo->exec("ALTER TABLE order_details ADD COLUMN item_skin VARCHAR(255) NULL AFTER quantity");
    $pdo->exec("ALTER TABLE order_details ADD COLUMN item_enc_skin VARCHAR(255) NULL AFTER item_skin");
    echo "Done!\n";
} else {
    echo "item_skin column already exists\n";
}

echo "\nAll columns added successfully!\n";