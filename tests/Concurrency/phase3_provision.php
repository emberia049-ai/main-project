<?php

/**
 * Shared provisioning for the Phase 3 disposable InnoDB concurrency fixtures.
 * Creates a database and user, applies the tracked migrations, converts the
 * fixture tables to InnoDB, gives NOT NULL columns safe defaults (the tracked
 * migrations are stricter than the legacy dump), and creates the legacy
 * product_stocks table that has no tracked migration.
 *
 * Returns a PDO connected as the fixture user.
 */

require_once __DIR__.'/phase3_fixture_bootstrap.php';

function p3pProvisionArtisan(string $root, array $env, array $args): void
{
    $cmd = array_merge([PHP_BINARY, $root.'/artisan'], $args);
    $process = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env, ['bypass_shell' => true]);
    if (!is_resource($process)) { throw new RuntimeException('Could not start artisan.'); }
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);
    if ($code !== 0) { throw new RuntimeException('artisan '.implode(' ', $args).' failed: '.$out.' '.$err); }
}

function p3pProvision(string $root, PDO $admin, string $database, string $username, string $password, int $port): PDO
{
    $admin->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $admin->exec("CREATE USER '$username'@'localhost' IDENTIFIED BY '$password'");
    $admin->exec("GRANT ALL ON `$database`.* TO '$username'@'localhost'");

    $env = getenv();
    $env['DB_CONNECTION'] = 'mysql';
    $env['DB_HOST'] = '127.0.0.1';
    $env['DB_PORT'] = (string) $port;
    $env['DB_DATABASE'] = $database;
    $env['DB_USERNAME'] = $username;
    $env['DB_PASSWORD'] = $password;
    $env['APP_ENV'] = 'testing';
    p3pProvisionArtisan($root, $env, ['migrate', '--force', '--no-interaction']);

    $db = new PDO("mysql:host=127.0.0.1;port={$port};dbname={$database}", $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE IF NOT EXISTS product_stocks(id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT, product_id BIGINT UNSIGNED NOT NULL, variant VARCHAR(255) NULL, sku VARCHAR(255) NULL, price DECIMAL(19,2) NULL, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX(product_id, variant)) ENGINE=InnoDB');

    $fixtureTables = ['products', 'product_seller_map', 'carts', 'orders', 'combined_orders', 'order_details'];
    foreach ($fixtureTables as $table) {
        $db->exec("ALTER TABLE `$table` ENGINE=InnoDB");
    }
    foreach ($fixtureTables as $table) {
        $columns = $db->query("SELECT COLUMN_NAME, DATA_TYPE, COLUMN_DEFAULT, IS_NULLABLE, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='".$table."'")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($columns as $column) {
            if ($column['IS_NULLABLE'] === 'YES' || $column['EXTRA'] === 'auto_increment' || $column['COLUMN_DEFAULT'] !== null) { continue; }
            $type = strtolower($column['DATA_TYPE']);
            if (in_array($type, ['text', 'blob', 'tinytext', 'mediumtext', 'longtext', 'tinyblob', 'mediumblob', 'longblob', 'json', 'geometry', 'date', 'time', 'year'], true)) { continue; }
            if (in_array($type, ['timestamp', 'datetime'], true)) {
                $default = '(CURRENT_TIMESTAMP)';
            } elseif (in_array($type, ['int', 'bigint', 'smallint', 'tinyint', 'mediumint', 'decimal', 'double', 'float'], true)) {
                $default = '0';
            } else {
                $default = "''";
            }
            $db->exec("ALTER TABLE `{$table}` ALTER COLUMN `{$column['COLUMN_NAME']}` SET DEFAULT {$default}");
        }
    }

    return $db;
}
