<?php

declare(strict_types=1);

/**
 * Read-only commerce database preflight.
 * Standalone PDO. No Composer and no Laravel boot.
 *
 * Exit 0: profile, inputs, manifest, identity, privilege review, and empty schema all pass.
 * Exit 2: a required check failed.
 * Exit 3: privilege interpretation needs manual review. That is a blocker, not a pass.
 */

const PREFLIGHT_PASS = 0;
const PREFLIGHT_FAIL = 2;
const PREFLIGHT_REVIEW = 3;

function preflight_finish(array $report, int $code, string $result, string $blocker): void
{
    $report['result'] = $result;
    $report['blocker'] = $blocker;
    foreach ($report as $name => $value) {
        echo $name . '=' . $value . PHP_EOL;
    }
    exit($code);
}

function preflight_query(PDO $pdo, string $sql, string $category, array $report): array
{
    try {
        $rows = $pdo->query($sql)->fetchAll();
        return is_array($rows) ? $rows : [];
    } catch (Throwable $exception) {
        $state = $exception instanceof PDOException ? (string) ($exception->errorInfo[0] ?? '') : '';
        $report['query_category'] = $category;
        $report['sqlstate'] = preg_match('/^[A-Z0-9]{5}$/', $state) === 1 ? $state : 'unknown';
        preflight_finish($report, PREFLIGHT_FAIL, 'FAIL', 'query_error');
    }
}

$report = [
    'profile' => 'NOT_CHECKED',
    'contract' => 'NOT_CHECKED',
    'manifest_schema' => 'NOT_CHECKED',
    'manifest_migrations' => 'NOT_CHECKED',
    'connect' => 'NOT_CHECKED',
    'identity' => 'NOT_CHECKED',
    'account_host' => 'NOT_CHECKED',
    'server_grant_semantics' => 'NOT_CHECKED',
    'roles' => 'NOT_CHECKED',
    'roles_evaluated' => 'NOT_CHECKED',
    'grant_scope' => 'NOT_CHECKED',
    'grant_issues' => 'NOT_CHECKED',
    'empty_schema' => 'NOT_CHECKED',
    'result' => 'FAIL',
    'blocker' => 'incomplete',
];

$profile = __DIR__ . DIRECTORY_SEPARATOR . 'php-cli.ini';
$scan = __DIR__ . DIRECTORY_SEPARATOR . 'ini-scan';
$loaded = php_ini_loaded_file();
$loadedReal = $loaded !== false ? realpath($loaded) : false;
$profileReal = realpath($profile);
$scanReal = realpath($scan);
$scanEnv = getenv('PHP_INI_SCAN_DIR');
$scanEnvReal = is_string($scanEnv) && $scanEnv !== '' ? realpath($scanEnv) : false;
$scanned = php_ini_scanned_files();
$profilePass = $loadedReal !== false
    && $profileReal !== false
    && strcasecmp($loadedReal, $profileReal) === 0
    && $scanReal !== false
    && $scanEnvReal !== false
    && strcasecmp($scanReal, $scanEnvReal) === 0
    && ($scanned === false || trim($scanned) === '')
    && (glob($scan . DIRECTORY_SEPARATOR . '*.ini') ?: []) === []
    && !extension_loaded('curl')
    && !function_exists('curl_init');
if (!$profilePass) {
    $report['profile'] = 'FAIL';
    preflight_finish($report, PREFLIGHT_FAIL, 'FAIL', 'profile_rejected');
}
$report['profile'] = 'PASS';

function preflight_input(string $name, bool &$present): string
{
    $value = getenv($name);
    $present = is_string($value) && $value !== '';
    return $present ? $value : '';
}

$present = false;
$connection = preflight_input('COMMERCE_TEST_DB_CONNECTION', $present);
$contractField = '';
$contractReason = '';
if (!$present) {
    $contractField = 'COMMERCE_TEST_DB_CONNECTION';
    $contractReason = 'absent';
}
$host = preflight_input('COMMERCE_TEST_DB_HOST', $present);
if ($contractReason === '' && !$present) {
    $contractField = 'COMMERCE_TEST_DB_HOST';
    $contractReason = 'absent';
}
$portText = preflight_input('COMMERCE_TEST_DB_PORT', $present);
if ($contractReason === '' && !$present) {
    $contractField = 'COMMERCE_TEST_DB_PORT';
    $contractReason = 'absent';
}
$database = preflight_input('COMMERCE_TEST_DB_DATABASE', $present);
if ($contractReason === '' && !$present) {
    $contractField = 'COMMERCE_TEST_DB_DATABASE';
    $contractReason = 'absent';
}
$username = preflight_input('COMMERCE_TEST_DB_USERNAME', $present);
if ($contractReason === '' && !$present) {
    $contractField = 'COMMERCE_TEST_DB_USERNAME';
    $contractReason = 'absent';
}
$password = preflight_input('COMMERCE_TEST_DB_PASSWORD', $present);
if ($contractReason === '' && !$present) {
    $contractField = 'COMMERCE_TEST_DB_PASSWORD';
    $contractReason = 'absent';
}
if ($contractReason === '' && (strlen($password) > 256 || str_contains($password, "\0"))) {
    $contractField = 'COMMERCE_TEST_DB_PASSWORD';
    $contractReason = 'invalid';
}
if ($contractReason === '' && $connection !== 'mysql') {
    $contractField = 'COMMERCE_TEST_DB_CONNECTION';
    $contractReason = 'not_mysql';
}
if ($contractReason === '' && $host !== '127.0.0.1') {
    $contractField = 'COMMERCE_TEST_DB_HOST';
    $contractReason = 'not_loopback';
}
if ($contractReason === '' && (preg_match('/^[0-9]{1,5}$/', $portText) !== 1 || (int) $portText < 1 || (int) $portText > 65535)) {
    $contractField = 'COMMERCE_TEST_DB_PORT';
    $contractReason = 'invalid';
}
if ($contractReason === '' && preg_match('/^bighouz_commerce_[a-z0-9_]{6,40}$/', $database) !== 1) {
    $contractField = 'COMMERCE_TEST_DB_DATABASE';
    $contractReason = 'pattern';
}
if ($contractReason === '' && (preg_match('/^[A-Za-z0-9_]{3,32}$/', $username) !== 1 || preg_match('/^(root|admin|sa)$/i', $username) === 1)) {
    $contractField = 'COMMERCE_TEST_DB_USERNAME';
    $contractReason = 'pattern';
}
$pairs = [
    'DB_CONNECTION' => $connection,
    'DB_HOST' => $host,
    'DB_PORT' => $portText,
    'DB_DATABASE' => $database,
    'DB_USERNAME' => $username,
    'DB_PASSWORD' => $password,
];
foreach ($pairs as $inheritedName => $expected) {
    if ($contractReason !== '') {
        break;
    }
    $inheritedPresent = false;
    $inherited = preflight_input($inheritedName, $inheritedPresent);
    if ($inheritedPresent && !hash_equals($expected, $inherited)) {
        $contractField = $inheritedName;
        $contractReason = 'inherited_mismatch';
    }
}
foreach (['COMMERCE_TEST_DB_URL', 'COMMERCE_TEST_DB_SOCKET', 'DB_URL', 'DATABASE_URL', 'DB_SOCKET'] as $forbidden) {
    if ($contractReason !== '') {
        break;
    }
    $forbiddenPresent = false;
    preflight_input($forbidden, $forbiddenPresent);
    if ($forbiddenPresent) {
        $contractField = $forbidden;
        $contractReason = 'must_be_empty';
    }
}
if ($contractReason !== '') {
    $report['contract'] = 'FAIL field=' . $contractField . ' reason=' . $contractReason;
    preflight_finish($report, PREFLIGHT_FAIL, 'FAIL', 'input_rejected');
}
$report['contract'] = 'PASS';

$root = dirname(__DIR__, 2);
$manifest = require __DIR__ . DIRECTORY_SEPARATOR . 'schema-manifest.php';
$schemaPath = $root . DIRECTORY_SEPARATOR . 'bighouz_db_schema.sql';
$schemaHash = is_file($schemaPath) ? hash_file('sha256', $schemaPath) : false;
$schemaBytes = is_file($schemaPath) ? filesize($schemaPath) : false;
$schemaMatch = is_string($schemaHash)
    && is_int($schemaBytes)
    && hash_equals((string) ($manifest['schema_sha256'] ?? ''), $schemaHash)
    && $schemaBytes === (int) ($manifest['schema_bytes'] ?? -1);
$migrationMatch = true;
$migrations = $manifest['migrations'] ?? null;
if (!is_array($migrations)) {
    $migrationMatch = false;
} else {
    foreach ($migrations as $migration) {
        if (!is_array($migration)) {
            $migrationMatch = false;
            break;
        }
        $relative = str_replace('/', DIRECTORY_SEPARATOR, (string) ($migration['path'] ?? ''));
        $path = $root . DIRECTORY_SEPARATOR . $relative;
        $digest = is_file($path) ? hash_file('sha256', $path) : false;
        if (!is_string($digest) || !hash_equals((string) ($migration['sha256'] ?? ''), $digest)) {
            $migrationMatch = false;
            break;
        }
    }
}
$report['manifest_schema'] = $schemaMatch ? 'match' : 'mismatch';
$report['manifest_migrations'] = $migrationMatch ? 'match' : 'mismatch';
if (!$schemaMatch || !$migrationMatch) {
    preflight_finish($report, PREFLIGHT_FAIL, 'FAIL', 'manifest_mismatch');
}

if (!extension_loaded('pdo_mysql')) {
    $report['connect'] = 'FAIL';
    $report['query_category'] = 'connection';
    preflight_finish($report, PREFLIGHT_FAIL, 'FAIL', 'query_error');
}

try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=' . $portText . ';dbname=' . $database . ';charset=utf8mb4',
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );
} catch (Throwable $exception) {
    $state = $exception instanceof PDOException ? (string) ($exception->errorInfo[0] ?? '') : '';
    $report['connect'] = 'FAIL';
    $report['query_category'] = 'connection';
    $report['sqlstate'] = preg_match('/^[A-Z0-9]{5}$/', $state) === 1 ? $state : 'unknown';
    preflight_finish($report, PREFLIGHT_FAIL, 'FAIL', 'connection_rejected');
}
$report['connect'] = 'PASS';

$identityRows = preflight_query($pdo, 'SELECT DATABASE() AS db_name, CURRENT_USER() AS account', 'identity_query', $report);
$identityRow = $identityRows[0] ?? [];
$account = (string) ($identityRow['account'] ?? '');
$at = strrpos($account, '@');
$accountUser = $at === false ? '' : substr($account, 0, $at);
$accountHost = $at === false ? '' : substr($account, $at + 1);
$identity = hash_equals($database, (string) ($identityRow['db_name'] ?? ''))
    && hash_equals($username, $accountUser)
    && in_array($accountHost, ['127.0.0.1', 'localhost'], true);
$report['identity'] = $identity ? 'YES' : 'NO';
$report['account_host'] = $accountHost !== '' ? $accountHost : 'unparsed';
if (!$identity) {
    preflight_finish($report, PREFLIGHT_FAIL, 'FAIL', 'identity_mismatch');
}

$versionRows = preflight_query($pdo, 'SELECT VERSION() AS server_version, @@version_comment AS server_comment', 'server_query', $report);
$version = (string) ($versionRows[0]['server_version'] ?? '');
$comment = (string) ($versionRows[0]['server_comment'] ?? '');
$partialRows = preflight_query($pdo, "SHOW VARIABLES LIKE 'partial_revokes'", 'server_query', $report);
$partial = '';
if ($partialRows !== []) {
    $partial = strtolower((string) ($partialRows[0]['Value'] ?? $partialRows[0]['value'] ?? ''));
}
$mysqlFamily = preg_match('/^(?:5\.7|8\.0|8\.4|9\.\d+)\.\d+(?:[-.].*)?$/', $version) === 1
    && stripos($comment, 'MySQL') !== false
    && stripos($comment, 'MariaDB') === false;
$partialKnownOff = $partial === '' || $partial === 'off' || $partial === '0';
$semanticsKnown = $mysqlFamily && $partialKnownOff;
$report['server_grant_semantics'] = $semanticsKnown ? 'known' : 'unknown';

function preflight_known_privileges(): array
{
    return [
        'ALL PRIVILEGES', 'CREATE TEMPORARY TABLES', 'CREATE TABLESPACE', 'REPLICATION SLAVE',
        'REPLICATION CLIENT', 'SHOW DATABASES', 'CREATE ROUTINE', 'ALTER ROUTINE', 'CREATE VIEW',
        'SHOW VIEW', 'LOCK TABLES', 'CREATE USER', 'GRANT OPTION', 'REFERENCES', 'SELECT', 'INSERT',
        'UPDATE', 'DELETE', 'CREATE', 'DROP', 'RELOAD', 'SHUTDOWN', 'PROCESS', 'FILE', 'INDEX',
        'ALTER', 'SUPER', 'EXECUTE', 'EVENT', 'TRIGGER', 'USAGE', 'ALL', 'PROXY',
    ];
}

function preflight_split_privileges(string $text): ?array
{
    $text = trim($text);
    $known = preflight_known_privileges();
    usort($known, static fn (string $left, string $right): int => strlen($right) <=> strlen($left));
    $found = [];
    while ($text !== '') {
        $text = ltrim($text, " \t,");
        if ($text === '') {
            break;
        }
        $matched = '';
        foreach ($known as $privilege) {
            if (strncasecmp($text, $privilege, strlen($privilege)) === 0) {
                $next = substr($text, strlen($privilege), 1);
                if ($next !== false && $next !== '' && $next !== ' ' && $next !== ',' && $next !== '(') {
                    continue;
                }
                $matched = strtoupper($privilege);
                $text = ltrim(substr($text, strlen($privilege)));
                break;
            }
        }
        if ($matched === '') {
            return null;
        }
        if (str_starts_with($text, '(')) {
            return null;
        }
        $found[] = $matched;
    }
    return $found === [] ? null : $found;
}

function preflight_split_target(string $target): ?array
{
    if ($target === '*.*') {
        return ['*', '*'];
    }
    if (preg_match('/^`((?:[^`]|``)*)`\.(\*|`(?:[^`]|``)*`)$/', $target, $match) === 1) {
        $schema = str_replace('``', '`', $match[1]);
        $object = $match[2] === '*' ? '*' : str_replace('``', '`', trim($match[2], '`'));
        return [$schema, $object, true];
    }
    if (preg_match('/^([A-Za-z0-9_%\\\\]+)\.(\*|[A-Za-z0-9_]+)$/', $target, $match) === 1) {
        return [$match[1], $match[2], false];
    }
    return null;
}

function preflight_schema_shape(string $schema): array
{
    $literal = '';
    $pattern = false;
    $length = strlen($schema);
    for ($index = 0; $index < $length; $index++) {
        $character = $schema[$index];
        if ($character === '\\' && $index + 1 < $length && ($schema[$index + 1] === '_' || $schema[$index + 1] === '%' || $schema[$index + 1] === '\\')) {
            $literal .= $schema[$index + 1];
            $index++;
            continue;
        }
        if ($character === '_' || $character === '%') {
            $pattern = true;
        }
        $literal .= $character;
    }
    return [$pattern, $literal];
}

function preflight_classify(array $privileges, string $schema, string $object, string $database, bool $semanticsKnown, bool $quotedSchema = false): array
{
    $issues = [];
    $global = $schema === '*' && $object === '*';
    if ($global) {
        foreach ($privileges as $privilege) {
            if ($privilege === 'GRANT OPTION') {
                $issues[] = 'grant_option';
            } elseif ($privilege !== 'USAGE') {
                $issues[] = 'global_privilege';
            }
        }
        return $issues;
    }
    [$pattern, $literal] = $quotedSchema ? [false, $schema] : preflight_schema_shape($schema);
    $objectPattern = false;
    if ($object !== '*') {
        [$objectPattern] = preflight_schema_shape($object);
    }
    if (!$semanticsKnown && ($pattern || $objectPattern || str_contains($schema, '\\') || str_contains($object, '\\'))) {
        $issues[] = 'wildcard_semantics_unknown';
        return $issues;
    }
    if ($pattern || $objectPattern) {
        $issues[] = 'schema_pattern';
        return $issues;
    }
    if ($literal !== $database) {
        $issues[] = 'other_schema';
        return $issues;
    }
    foreach ($privileges as $privilege) {
        if ($privilege === 'GRANT OPTION') {
            $issues[] = 'grant_option';
        }
    }
    return $issues;
}

function preflight_parse_roles(string $list): ?array
{
    $roles = [];
    $rest = trim($list);
    if ($rest === '') {
        return null;
    }
    while ($rest !== '') {
        if (preg_match('/^`([A-Za-z0-9_]+)`@`([A-Za-z0-9_.%\\\\-]+)`\s*,?\s*/', $rest, $match) !== 1
            && preg_match("/^'([A-Za-z0-9_]+)'@'([A-Za-z0-9_.%\\\\-]+)'\\s*,?\\s*/", $rest, $match) !== 1) {
            return null;
        }
        $roles[] = [$match[1], $match[2]];
        $rest = trim(substr($rest, strlen($match[0])));
    }
    return $roles;
}

function preflight_review_lines(array $lines, string $database, bool $semanticsKnown, array &$roles): array
{
    $issues = [];
    foreach ($lines as $line) {
        $line = preg_replace("/\\s+IDENTIFIED\\s+(?:WITH\\s+\\S+\\s+)?(?:AS|BY)\\s+(?:PASSWORD\\s+)?'[^']*'/i", '', $line) ?? '';
        if (preg_match('/WITH\s+GRANT\s+OPTION/i', $line) === 1) {
            $issues[] = 'grant_option';
        }
        if (preg_match('/^GRANT\s+(.+?)\s+ON\s+(\S+)\s+TO\s+/i', $line, $match) === 1) {
            $privileges = preflight_split_privileges($match[1]);
            $target = preflight_split_target($match[2]);
            if ($privileges === null || $target === null) {
                $issues[] = 'unrecognized_syntax';
                continue;
            }
            foreach (preflight_classify($privileges, $target[0], $target[1], $database, $semanticsKnown, $target[2] ?? false) as $issue) {
                $issues[] = $issue;
            }
            continue;
        }
        if (preg_match('/^GRANT\s+(.+)\s+TO\s+/i', $line, $match) === 1) {
            $parsed = preflight_parse_roles($match[1]);
            if ($parsed === null) {
                $issues[] = 'unrecognized_syntax';
                continue;
            }
            foreach ($parsed as $role) {
                $roles[] = $role;
            }
            continue;
        }
        $issues[] = 'unrecognized_syntax';
    }
    return $issues;
}

$directRows = preflight_query($pdo, 'SHOW GRANTS', 'grants_query', $report);
$direct = [];
foreach ($directRows as $row) {
    $direct[] = (string) array_values($row)[0];
}
$roles = [];
$issues = preflight_review_lines($direct, $database, $semanticsKnown, $roles);
$uniqueRoles = [];
foreach ($roles as $role) {
    $uniqueRoles[$role[0] . '@' . $role[1]] = $role;
}
$roles = array_values($uniqueRoles);
$report['roles'] = $roles === [] ? 'none' : 'present count=' . count($roles);
$rolesEvaluated = $roles === [] ? 'not_applicable' : 'NO';
if ($roles !== []) {
    $using = [];
    foreach ($roles as $role) {
        $using[] = "'" . str_replace("'", "''", $role[0]) . "'@'" . str_replace("'", "''", $role[1]) . "'";
    }
    try {
        $expandedRows = $pdo->query('SHOW GRANTS FOR CURRENT_USER() USING ' . implode(', ', $using))->fetchAll();
        $expanded = [];
        foreach ($expandedRows as $row) {
            $expanded[] = (string) array_values($row)[0];
        }
        $ignoredRoles = [];
        foreach (preflight_review_lines($expanded, $database, $semanticsKnown, $ignoredRoles) as $issue) {
            $issues[] = $issue;
        }
        $rolesEvaluated = 'YES';
    } catch (Throwable $exception) {
        $state = $exception instanceof PDOException ? (string) ($exception->errorInfo[0] ?? '') : '';
        $report['query_category'] = 'role_query';
        $report['sqlstate'] = preg_match('/^[A-Z0-9]{5}$/', $state) === 1 ? $state : 'unknown';
        $issues[] = 'role_expansion_failed';
        $rolesEvaluated = 'NO';
    }
}
$report['roles_evaluated'] = $rolesEvaluated;
$issues = array_values(array_unique($issues));
$failIssues = array_values(array_intersect($issues, ['global_privilege', 'other_schema', 'grant_option']));
$report['grant_issues'] = $issues === [] ? 'none' : implode(',', $issues);
if ($failIssues !== []) {
    $report['grant_scope'] = 'fail';
    $grantCode = PREFLIGHT_FAIL;
    $grantBlocker = 'privilege_rejected';
} elseif ($issues !== []) {
    $report['grant_scope'] = 'review';
    $grantCode = PREFLIGHT_REVIEW;
    $grantBlocker = 'manual_review';
} elseif ($rolesEvaluated === 'NO') {
    $report['grant_scope'] = 'review';
    $grantCode = PREFLIGHT_REVIEW;
    $grantBlocker = 'manual_review';
} else {
    $report['grant_scope'] = 'acceptable';
    $grantCode = PREFLIGHT_PASS;
    $grantBlocker = 'none';
}

$objectRows = preflight_query(
    $pdo,
    "SELECT TABLE_TYPE AS object_type, COUNT(*) AS object_count
     FROM information_schema.tables
     WHERE table_schema = DATABASE()
       AND TABLE_TYPE IN ('BASE TABLE', 'VIEW')
     GROUP BY TABLE_TYPE",
    'schema_query',
    $report
);
if ($objectRows === []) {
    $report['empty_schema'] = 'YES';
} else {
    $report['empty_schema'] = 'NO';
    preflight_finish($report, PREFLIGHT_FAIL, 'FAIL', 'schema_not_empty');
}

if ($grantCode !== PREFLIGHT_PASS) {
    preflight_finish($report, $grantCode, $grantCode === PREFLIGHT_REVIEW ? 'REVIEW' : 'FAIL', $grantBlocker);
}
preflight_finish($report, PREFLIGHT_PASS, 'PASS', 'none');
