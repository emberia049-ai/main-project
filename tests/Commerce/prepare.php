<?php

declare(strict_types=1);

/**
 * Prepare or reset the disposable commerce database.
 * Schema work restarts under tests/Commerce/php-cli.ini when this process loaded cURL.
 * Migration children use that same profile, create the application from bootstrap/app.php,
 * and attach the harness before the console kernel runs one allowlisted migration.
 */

$commerceHarnessLibraryOnly = true;
require __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

$arguments = $_SERVER['argv'] ?? [];
array_shift($arguments);
commerce_harness_reexec_profile(__FILE__, $arguments);
if (in_array('--migrate-child', $arguments, true)) {
    try {
        $status = commerce_prepare_migrate_child($arguments);
    } catch (CommerceHarnessRejection $rejection) {
        fwrite(STDERR, 'commerce harness: ' . $rejection->getMessage() . PHP_EOL);
        exit(1);
    }
    exit($status);
}
$check = false;
$apply = false;
foreach ($arguments as $argument) {
    if (!is_string($argument)) {
        commerce_harness_fail('invalid schema argument');
    }
    if (preg_match('/COMMERCE_TEST_|DB_PASSWORD|DB_USERNAME|DB_URL|DB_DATABASE/i', $argument)) {
        commerce_harness_fail('credentials must be process inputs, not arguments');
    }
    if ($argument === '--check') {
        $check = true;
        continue;
    }
    if ($argument === '--apply') {
        $apply = true;
        continue;
    }
    commerce_harness_fail('unexpected schema argument');
}
if ($check && $apply) {
    commerce_harness_fail('schema check and schema write cannot be combined');
}

try {
commerce_harness_guard_database_process();
$manifest = commerce_prepare_manifest();
commerce_harness_assert_manifest_shape($manifest);
$schemaSql = commerce_prepare_verify_pins($manifest);

if ($check) {
    fwrite(STDOUT, "commerce harness: pins and database inputs accepted; no connection opened\n");
    exit(0);
}
if (!$apply) {
    fwrite(STDERR, "commerce harness: schema write not requested\n");
    exit(2);
}

commerce_prepare_assert_approval();
commerce_harness_assert_execution_allowed();
commerce_prepare_apply($manifest, $schemaSql);
fwrite(STDOUT, "commerce harness: schema preparation finished for the approved disposable database\n");
exit(0);
} catch (CommerceHarnessRejection $rejection) {
    fwrite(STDERR, 'commerce harness: ' . $rejection->getMessage() . PHP_EOL);
    exit(1);
}

function commerce_prepare_manifest(): array
{
    $manifestFile = __DIR__ . DIRECTORY_SEPARATOR . 'schema-manifest.php';
    $manifest = require $manifestFile;
    if (!is_array($manifest) || !isset($manifest['migrations']) || !is_array($manifest['migrations'])) {
        commerce_harness_fail('schema manifest is unusable');
    }
    return $manifest;
}

function commerce_prepare_verify_pins(array $manifest): string
{
    $root = commerce_harness_root();
    $schemaName = (string) ($manifest['schema_file'] ?? '');
    if ($schemaName !== 'bighouz_db_schema.sql') {
        commerce_harness_fail('schema file pin rejected');
    }
    $schemaPath = $root . DIRECTORY_SEPARATOR . $schemaName;
    $realSchema = realpath($schemaPath);
    $realRoot = realpath($root);
    if ($realSchema === false || $realRoot === false) {
        commerce_harness_fail('schema file pin rejected');
    }
    $realSchema = str_replace('\\', '/', $realSchema);
    $realRoot = rtrim(str_replace('\\', '/', $realRoot), '/');
    if ($realSchema !== $realRoot . '/' . $schemaName) {
        commerce_harness_fail('schema file pin rejected');
    }
    $bytes = filesize($schemaPath);
    if ($bytes !== (int) ($manifest['schema_bytes'] ?? -1)) {
        commerce_harness_fail('schema file pin rejected');
    }
    $digest = hash_file('sha256', $schemaPath);
    if (!is_string($digest) || !hash_equals((string) $manifest['schema_sha256'], $digest)) {
        commerce_harness_fail('schema file pin rejected');
    }

    $forbidden = str_replace('\\', '/', (string) ($manifest['forbidden_migration'] ?? ''));
    if ($forbidden === '') {
        commerce_harness_fail('schema manifest is unusable');
    }
    foreach ($manifest['migrations'] as $migration) {
        if (!is_array($migration)) {
            commerce_harness_fail('schema manifest is unusable');
        }
        $relative = str_replace('\\', '/', (string) ($migration['path'] ?? ''));
        if ($relative === '' || $relative === $forbidden || str_contains($relative, '..')) {
            commerce_harness_fail('migration pin rejected');
        }
        $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $realMigration = realpath($path);
        if ($realMigration === false) {
            commerce_harness_fail('migration pin rejected');
        }
        $realMigration = str_replace('\\', '/', $realMigration);
        if ($realMigration !== $realRoot . '/' . $relative) {
            commerce_harness_fail('migration pin rejected');
        }
        $migrationDigest = hash_file('sha256', $path);
        if (!is_string($migrationDigest) || !hash_equals((string) ($migration['sha256'] ?? ''), $migrationDigest)) {
            commerce_harness_fail('migration pin rejected');
        }
    }

    $sql = file_get_contents($schemaPath);
    if (!is_string($sql) || $sql === '') {
        commerce_harness_fail('schema file pin rejected');
    }
    return $sql;
}

function commerce_prepare_assert_approval(): void
{
    $action = commerce_harness_input('COMMERCE_TEST_SCHEMA_ACTION');
    if ($action !== 'prepare' && $action !== 'reset') {
        commerce_harness_fail('schema action rejected');
    }
    if (commerce_harness_input('COMMERCE_TEST_SCHEMA_APPROVED') !== 'yes') {
        commerce_harness_fail('schema write is not approved');
    }
    if (commerce_harness_input('COMMERCE_TEST_SCHEMA_FORCE') !== '') {
        commerce_harness_fail('force reset is not available');
    }
    if ($action === 'reset' && commerce_harness_input('COMMERCE_TEST_SCHEMA_RESET') !== 'yes') {
        commerce_harness_fail('schema reset is not approved');
    }
}

function commerce_prepare_apply(array $manifest, string $sql): void
{
    $statements = commerce_prepare_statements($sql);
    if ($statements === []) {
        commerce_harness_fail('schema file produced no statements');
    }
    $allowlist = commerce_prepare_allowlist($statements, $manifest);
    $pdo = commerce_prepare_connect();
    $started = false;
    $identity = null;
    try {
        $identity = commerce_harness_assert_pdo_identity($pdo);
        $tables = commerce_prepare_tables($pdo);
        $action = commerce_harness_input('COMMERCE_TEST_SCHEMA_ACTION');
        if ($action === 'prepare' && $tables !== []) {
            commerce_harness_fail('database is not empty');
        }
        if ($action === 'reset') {
            $marker = commerce_prepare_read_marker($pdo);
            $decision = commerce_harness_reset_decision(
                $marker,
                $tables,
                $allowlist,
                (string) $manifest['harness_id'],
                (string) $manifest['version'],
                $identity['database'],
                $identity['account']
            );
            if ($decision !== 'allow') {
                commerce_harness_fail($decision);
            }
            $started = true;
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach ($tables as $table) {
                $pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '``', $table) . '`');
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
        $started = true;
        foreach ($statements as $index => $statement) {
            commerce_prepare_assert_statement_allowed($statement);
            try {
                $pdo->exec($statement);
            } catch (Throwable $exception) {
                commerce_harness_fail('schema statement rejected at index ' . $index);
            }
        }
        commerce_prepare_migrate($manifest);
        commerce_prepare_write_marker($pdo, $manifest, $identity, 'ready');
    } catch (CommerceHarnessRejection $rejection) {
        if ($started && is_array($identity)) {
            commerce_prepare_write_marker($pdo, $manifest, $identity, 'incomplete');
        }
        throw $rejection;
    } catch (Throwable $exception) {
        if ($started && is_array($identity)) {
            commerce_prepare_write_marker($pdo, $manifest, $identity, 'incomplete');
        }
        commerce_harness_fail('schema preparation rejected');
    } finally {
        $pdo = null;
    }
}

function commerce_prepare_connect(): PDO
{
    if (!extension_loaded('pdo_mysql')) {
        commerce_harness_fail('pdo_mysql is required for schema preparation');
    }
    $dsn = 'mysql:host=127.0.0.1;port=' . commerce_harness_input('DB_PORT')
        . ';dbname=' . commerce_harness_input('DB_DATABASE')
        . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
        $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = false;
    }
    try {
        return new PDO(
            $dsn,
            commerce_harness_input('DB_USERNAME'),
            commerce_harness_input('DB_PASSWORD'),
            $options
        );
    } catch (Throwable $exception) {
        commerce_harness_fail('database connection rejected');
    }
}

function commerce_prepare_read_marker(PDO $pdo): ?array
{
    $exists = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $exists->execute(['commerce_harness_marker']);
    if ((int) $exists->fetchColumn() !== 1) {
        return null;
    }
    $row = $pdo->query(
        'SELECT harness_id, manifest_version, state, database_name, account FROM commerce_harness_marker WHERE singleton_id = 1'
    )->fetch();
    return is_array($row) ? $row : null;
}

function commerce_prepare_write_marker(PDO $pdo, array $manifest, array $identity, string $state): void
{
    if ($state !== 'ready' && $state !== 'incomplete') {
        return;
    }
    try {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `commerce_harness_marker` (
                `singleton_id` tinyint NOT NULL,
                `harness_id` varchar(64) NOT NULL,
                `manifest_version` varchar(16) NOT NULL,
                `state` varchar(16) NOT NULL,
                `database_name` varchar(64) NOT NULL,
                `account` varchar(128) NOT NULL,
                PRIMARY KEY (`singleton_id`)
            )'
        );
        $statement = $pdo->prepare(
            'REPLACE INTO `commerce_harness_marker`
                (`singleton_id`, `harness_id`, `manifest_version`, `state`, `database_name`, `account`)
             VALUES (1, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            (string) $manifest['harness_id'],
            (string) $manifest['version'],
            $state,
            (string) $identity['database'],
            (string) $identity['account'],
        ]);
    } catch (Throwable $exception) {
        if ($state === 'ready') {
            commerce_harness_fail('harness marker rejected');
        }
    }
}

function commerce_prepare_tables(PDO $pdo): array
{
    $rows = $pdo->query(
        "SELECT table_name, table_type FROM information_schema.tables WHERE table_schema = DATABASE()"
    )->fetchAll();
    $tables = [];
    foreach ($rows as $row) {
        $name = (string) ($row['table_name'] ?? $row['TABLE_NAME'] ?? '');
        $type = strtoupper((string) ($row['table_type'] ?? $row['TABLE_TYPE'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            commerce_harness_fail('database contains an unexpected table name');
        }
        if ($type !== 'BASE TABLE') {
            commerce_harness_fail('database contains an object that is not a base table');
        }
        $tables[] = $name;
    }
    return $tables;
}

function commerce_prepare_allowlist(array $statements, array $manifest): array
{
    $allow = [];
    $createCount = 0;
    foreach ($statements as $statement) {
        if (preg_match('/^CREATE\s+TABLE\s+`([A-Za-z0-9_]+)`/i', $statement, $matches) === 1) {
            $allow[$matches[1]] = true;
            $createCount++;
        }
    }
    if ($createCount !== (int) ($manifest['baseline_table_count'] ?? -1)) {
        commerce_harness_fail('schema table count rejected');
    }
    foreach (array_keys((array) ($manifest['extra_tables'] ?? [])) as $extra) {
        $extra = (string) $extra;
        if (!preg_match('/^[A-Za-z0-9_]+$/', $extra)) {
            commerce_harness_fail('schema manifest is unusable');
        }
        $allow[$extra] = true;
    }
    if ($allow === []) {
        commerce_harness_fail('schema file produced no tables');
    }
    return $allow;
}

function commerce_prepare_statements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $length = strlen($sql);
    $quote = null;
    for ($i = 0; $i < $length; $i++) {
        $character = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';
        if ($quote === null && $character === '-' && $next === '-') {
            while ($i < $length && $sql[$i] !== "\n") {
                $i++;
            }
            continue;
        }
        if ($quote === null && $character === '#') {
            while ($i < $length && $sql[$i] !== "\n") {
                $i++;
            }
            continue;
        }
        if ($quote === null && $character === '/' && $next === '*') {
            $executable = ($i + 2 < $length && $sql[$i + 2] === '!');
            $end = strpos($sql, '*/', $i + 2);
            if ($end === false) {
                commerce_harness_fail('schema file has an unterminated comment');
            }
            if ($executable) {
                $buffer .= substr($sql, $i, $end + 2 - $i);
            }
            $i = $end + 1;
            continue;
        }
        if ($quote !== null) {
            $buffer .= $character;
            if ($character === '\\' && $quote !== '`') {
                $nextCharacter = $i + 1 < $length ? $sql[$i + 1] : '';
                if ($nextCharacter !== '') {
                    $buffer .= $nextCharacter;
                    $i++;
                }
                continue;
            }
            if ($character === $quote) {
                if ($quote === '`' && $next === '`') {
                    $buffer .= '`';
                    $i++;
                    continue;
                }
                $quote = null;
            }
            continue;
        }
        if ($character === '\'' || $character === '"' || $character === '`') {
            $quote = $character;
            $buffer .= $character;
            continue;
        }
        if ($character === ';') {
            $statement = trim($buffer);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $buffer = '';
            continue;
        }
        $buffer .= $character;
    }
    if ($quote !== null) {
        commerce_harness_fail('schema file has an unterminated quote');
    }
    $tail = trim($buffer);
    if ($tail !== '') {
        $statements[] = $tail;
    }
    return $statements;
}

function commerce_prepare_assert_statement_allowed(string $statement): void
{
    $lead = commerce_prepare_leading_sql($statement);
    if (preg_match('/^(INSERT|REPLACE|LOAD|GRANT|REVOKE|CALL|DELIMITER|SOURCE|USE)\b/i', $lead) === 1) {
        commerce_harness_fail('schema file contains a statement the harness will not run');
    }
    if (preg_match('/^(CREATE|DROP|ALTER)\s+(DATABASE|SCHEMA|USER|ROLE|VIEW|TRIGGER|PROCEDURE|FUNCTION|EVENT|SERVER)\b/i', $lead) === 1) {
        commerce_harness_fail('schema file contains a statement the harness will not run');
    }
    if (preg_match('/\b(DEFINER|INTO\s+OUTFILE|INTO\s+DUMPFILE|LOAD_FILE\s*\()/i', $statement) === 1) {
        commerce_harness_fail('schema file contains a statement the harness will not run');
    }
}

function commerce_prepare_leading_sql(string $statement): string
{
    $sql = ltrim($statement);
    if (!str_starts_with($sql, '/*!')) {
        return $sql;
    }
    $end = strpos($sql, '*/');
    if ($end === false) {
        commerce_harness_fail('schema file has an unterminated comment');
    }
    $inner = substr($sql, 0, $end);
    $inner = preg_replace('/^\/\*!\d*/', '', $inner);
    return ltrim((string) $inner);
}

function commerce_prepare_migrate_child(array $arguments): int
{
    $path = '';
    foreach ($arguments as $argument) {
        if ($argument === '--migrate-child') {
            continue;
        }
        if (str_starts_with($argument, '--path=')) {
            if ($path !== '') {
                commerce_harness_fail('unexpected schema argument');
            }
            $path = str_replace('\\', '/', substr($argument, 7));
            continue;
        }
        commerce_harness_fail('unexpected schema argument');
    }
    $manifest = commerce_prepare_manifest();
    commerce_harness_assert_manifest_shape($manifest);
    $known = [];
    foreach ($manifest['migrations'] as $migration) {
        $known[] = str_replace('\\', '/', (string) ($migration['path'] ?? ''));
    }
    if (!in_array($path, $known, true)) {
        commerce_harness_fail('migration pin rejected');
    }
    commerce_harness_suppress_myfatoorah(commerce_harness_root());
    commerce_harness_guard_test_process();
    commerce_harness_assert_execution_allowed();
    $root = commerce_harness_root();
    require $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    $app = require $root . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'app.php';
    if (!is_object($app)) {
        commerce_harness_fail('application creation rejected');
    }
    commerce_harness_attach($app);
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $input = new Symfony\Component\Console\Input\ArgvInput([
        'artisan',
        'migrate',
        '--path=' . $path,
        '--force',
        '--no-interaction',
    ]);
    $status = $kernel->handle($input, new Symfony\Component\Console\Output\ConsoleOutput());
    $kernel->terminate($input, $status);
    return (int) $status;
}

function commerce_prepare_migrate(array $manifest): void
{
    $root = commerce_harness_root();
    $script = __DIR__ . DIRECTORY_SEPARATOR . 'prepare.php';
    if (!is_file($script)) {
        commerce_harness_fail('migration runner is incomplete');
    }
    $password = commerce_harness_input('DB_PASSWORD');
    foreach ($manifest['migrations'] as $migration) {
        $relative = str_replace('\\', '/', (string) $migration['path']);
        commerce_harness_pin_ini_scan();
        $command = commerce_harness_php_command($script, [
            '--migrate-child',
            '--path=' . $relative,
        ]);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $pipes = [];
        $process = proc_open($command, $descriptors, $pipes, $root);
        if (!is_resource($process)) {
            commerce_harness_fail('migration process rejected');
        }
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            commerce_prepare_redact((string) $output . (string) $errors, $password);
            commerce_harness_fail('migration rejected: ' . $relative . ' (exit ' . $exitCode . ')');
        }
    }
}

function commerce_prepare_redact(string $text, string $secret): string
{
    if ($secret !== '') {
        $text = str_replace($secret, '[redacted]', $text);
    }
    if (strlen($text) > 4000) {
        $text = substr($text, -4000);
    }
    return $text;
}
