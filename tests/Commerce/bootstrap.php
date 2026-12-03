<?php

declare(strict_types=1);

/**
 * Commerce-harness guards. This file must not open a database connection.
 * tests/Commerce/launch.php loads it before Composer. PHPUnit loads it again
 * before any test. Schema preparation loads it before any schema write.
 */

if (!function_exists('commerce_harness_root')) {
    function commerce_harness_root(): string
    {
        return dirname(__DIR__, 2);
    }

    function commerce_harness_fail(string $reason): void
    {
        if (!empty($GLOBALS['COMMERCE_HARNESS_ASSERT'])) {
            throw new CommerceHarnessRejection($reason);
        }
        fwrite(STDERR, 'commerce harness: ' . $reason . PHP_EOL);
        exit(1);
    }

    function commerce_harness_input(string $name, ?bool &$present = null): string
    {
        if (array_key_exists($name, $_SERVER)) {
            $present = true;
            return (string) $_SERVER[$name];
        }
        if (array_key_exists($name, $_ENV)) {
            $present = true;
            return (string) $_ENV[$name];
        }
        $value = getenv($name);
        if ($value === false) {
            $present = false;
            return '';
        }
        $present = true;
        return $value;
    }

    function commerce_harness_assign(string $name, string $value): void
    {
        putenv($name . '=' . $value);
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }

    function commerce_harness_clear(string $name): void
    {
        putenv($name);
        unset($_ENV[$name], $_SERVER[$name]);
    }

    function commerce_harness_myfatoorah_loaded(): bool
    {
        foreach (get_included_files() as $included) {
            $normalized = str_replace('\\', '/', $included);
            if (str_ends_with($normalized, '/myfatoorah/library/autoload.php')) {
                return true;
            }
        }
        return false;
    }

    function commerce_harness_suppress_myfatoorah(string $root): void
    {
        if (commerce_harness_myfatoorah_loaded()) {
            commerce_harness_fail('MyFatoorah autoload already ran; start through tests/Commerce/launch.php');
        }

        $mapFile = $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'composer' . DIRECTORY_SEPARATOR . 'autoload_files.php';
        if (!is_file($mapFile)) {
            commerce_harness_fail('Composer autoload map is missing');
        }

        $map = require $mapFile;
        if (!is_array($map)) {
            commerce_harness_fail('Composer autoload map is unusable');
        }
        $mapped = commerce_harness_validate_myfatoorah_map($map);
        $fileId = '25816eff4fe327907d5e058e7312d09b';
        if (!is_file($mapped)) {
            commerce_harness_fail('MyFatoorah autoload mapping changed; refusing to start');
        }

        if (!isset($GLOBALS['__composer_autoload_files']) || !is_array($GLOBALS['__composer_autoload_files'])) {
            $GLOBALS['__composer_autoload_files'] = [];
        }
        $GLOBALS['__composer_autoload_files'][$fileId] = true;
        commerce_harness_assign('COMMERCE_TEST_MYFATOORAH_SUPPRESSED', '1');
    }

    function commerce_harness_assert_myfatoorah_suppressed(): void
    {
        if (commerce_harness_myfatoorah_loaded()) {
            commerce_harness_fail('MyFatoorah autoload already ran; start through tests/Commerce/launch.php');
        }
        if (commerce_harness_input('COMMERCE_TEST_MYFATOORAH_SUPPRESSED') !== '1') {
            commerce_harness_fail('MyFatoorah autoload was not suppressed before Composer; use tests/Commerce/launch.php');
        }
    }

    function commerce_harness_assert_no_config_cache(string $root): void
    {
        if (commerce_harness_input('APP_CONFIG_CACHE') !== '') {
            commerce_harness_fail('alternate config cache path is not allowed');
        }
        $cache = $root . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'config.php';
        if (is_file($cache)) {
            commerce_harness_fail('config cache is present; refusing to continue');
        }
    }

    function commerce_harness_install_database_env(): void
    {
        if (commerce_harness_input('DB_URL') !== '' || commerce_harness_input('COMMERCE_TEST_DB_URL') !== '' || commerce_harness_input('DATABASE_URL') !== '') {
            commerce_harness_fail('DB_URL is not allowed');
        }
        if (commerce_harness_input('DB_SOCKET') !== '' || commerce_harness_input('COMMERCE_TEST_DB_SOCKET') !== '') {
            commerce_harness_fail('database socket is not allowed');
        }

        $sources = [
            'DB_CONNECTION' => 'COMMERCE_TEST_DB_CONNECTION',
            'DB_HOST' => 'COMMERCE_TEST_DB_HOST',
            'DB_PORT' => 'COMMERCE_TEST_DB_PORT',
            'DB_DATABASE' => 'COMMERCE_TEST_DB_DATABASE',
            'DB_USERNAME' => 'COMMERCE_TEST_DB_USERNAME',
            'DB_PASSWORD' => 'COMMERCE_TEST_DB_PASSWORD',
        ];
        $values = [];
        foreach ($sources as $destination => $source) {
            $present = false;
            $values[$destination] = commerce_harness_input($source, $present);
            if (!$present) {
                commerce_harness_fail('required commerce test database input is missing');
            }
            $inheritedPresent = false;
            $inherited = commerce_harness_input($destination, $inheritedPresent);
            if ($inheritedPresent && !hash_equals($inherited, $values[$destination])) {
                commerce_harness_fail('inherited database setting does not match the commerce test input');
            }
        }

        if ($values['DB_CONNECTION'] !== 'mysql') {
            commerce_harness_fail('database driver rejected');
        }
        if ($values['DB_HOST'] !== '127.0.0.1') {
            commerce_harness_fail('database host rejected');
        }
        if (!preg_match('/^[0-9]{1,5}$/', $values['DB_PORT'])) {
            commerce_harness_fail('database port rejected');
        }
        $port = (int) $values['DB_PORT'];
        if ($port < 1 || $port > 65535) {
            commerce_harness_fail('database port rejected');
        }
        if (!preg_match('/^bighouz_commerce_[a-z0-9_]{6,40}$/', $values['DB_DATABASE'])) {
            commerce_harness_fail('database name rejected');
        }
        if (!preg_match('/^[A-Za-z0-9_]{3,32}$/', $values['DB_USERNAME'])
            || preg_match('/^(root|admin|sa)$/i', $values['DB_USERNAME'])) {
            commerce_harness_fail('database user rejected');
        }
        if ($values['DB_PASSWORD'] === '' || strlen($values['DB_PASSWORD']) > 256 || str_contains($values['DB_PASSWORD'], "\0")) {
            commerce_harness_fail('database password rejected');
        }

        foreach ($values as $name => $value) {
            commerce_harness_assign($name, $value);
        }
        commerce_harness_clear('DB_URL');
        commerce_harness_assign('DB_SOCKET', '');
    }

    function commerce_harness_install_runtime_env(): void
    {
        $forced = [
            'APP_ENV' => 'testing',
            'CACHE_DRIVER' => 'array',
            'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_DRIVER' => 'array',
            'MAIL_MAILER' => 'array',
            'BCRYPT_ROUNDS' => '4',
        ];
        foreach ($forced as $name => $value) {
            commerce_harness_assign($name, $value);
        }
    }

    function commerce_harness_guard_database_process(): void
    {
        if (commerce_harness_myfatoorah_loaded()) {
            commerce_harness_fail('MyFatoorah autoload already ran; start from a clean PHP process');
        }
        commerce_harness_assert_no_config_cache(commerce_harness_root());
        commerce_harness_install_database_env();
        commerce_harness_install_runtime_env();
    }

    function commerce_harness_guard_test_process(): void
    {
        commerce_harness_assert_myfatoorah_suppressed();
        commerce_harness_guard_database_process();
    }

    function commerce_harness_validate_myfatoorah_map(array $map): string
    {
        $fileId = '25816eff4fe327907d5e058e7312d09b';
        $matches = [];
        foreach ($map as $id => $path) {
            $normalized = str_replace('\\', '/', (string) $path);
            if (str_contains($normalized, '/myfatoorah/library/autoload.php')) {
                $matches[(string) $id] = $normalized;
            }
        }
        if (count($matches) !== 1 || !isset($matches[$fileId])) {
            commerce_harness_fail('MyFatoorah autoload mapping changed; refusing to start');
        }
        return $matches[$fileId];
    }

    function commerce_harness_execution_block_reason(bool $curlLoaded): ?string
    {
        if (commerce_harness_input('COMMERCE_TEST_NETWORK_ISOLATED') !== '') {
            return 'a network-isolation flag is not evidence';
        }
        if ($curlLoaded) {
            return 'test PHP profile still exposes cURL';
        }
        return null;
    }

    function commerce_harness_php_profile(): string
    {
        return __DIR__ . DIRECTORY_SEPARATOR . 'php-cli.ini';
    }

    function commerce_harness_ini_scan_dir(): string
    {
        return __DIR__ . DIRECTORY_SEPARATOR . 'ini-scan';
    }

    function commerce_harness_pin_ini_scan(): void
    {
        $scan = commerce_harness_ini_scan_dir();
        if (!is_dir($scan)) {
            commerce_harness_fail('test PHP profile scan directory is missing');
        }
        foreach (glob($scan . DIRECTORY_SEPARATOR . '*.ini') ?: [] as $extraIni) {
            commerce_harness_fail('test PHP profile scan directory is not empty');
        }
        commerce_harness_assign('PHP_INI_SCAN_DIR', $scan);
    }

    function commerce_harness_php_command(string $script, array $arguments): array
    {
        $profile = commerce_harness_php_profile();
        if (!is_file($profile)) {
            commerce_harness_fail('test PHP profile is missing');
        }
        return array_merge([PHP_BINARY, '-c', $profile, $script], $arguments);
    }

    function commerce_harness_reexec_profile(string $script, array $arguments): void
    {
        if (!extension_loaded('curl') && !function_exists('curl_init')) {
            return;
        }
        if (commerce_harness_input('COMMERCE_HARNESS_PHP_PROFILE') === '1') {
            commerce_harness_fail('test PHP profile still exposes cURL');
        }
        $resolved = realpath($script);
        $command = commerce_harness_php_command($resolved !== false ? $resolved : $script, $arguments);
        commerce_harness_pin_ini_scan();
        commerce_harness_assign('COMMERCE_HARNESS_PHP_PROFILE', '1');
        $escaped = [];
        foreach ($command as $part) {
            $escaped[] = escapeshellarg((string) $part);
        }
        $exitCode = 1;
        passthru(implode(' ', $escaped), $exitCode);
        exit(is_int($exitCode) ? $exitCode : 1);
    }

    function commerce_harness_assert_execution_allowed(): void
    {
        $reason = commerce_harness_execution_block_reason(extension_loaded('curl') || function_exists('curl_init'));
        if ($reason !== null) {
            commerce_harness_fail($reason);
        }
        commerce_harness_install_url_stream_block();
    }

    function commerce_harness_install_url_stream_block(): void
    {
        foreach (['http', 'https', 'ftp', 'ftps'] as $scheme) {
            if (in_array($scheme, stream_get_wrappers(), true)) {
                stream_wrapper_unregister($scheme);
            }
            stream_wrapper_register($scheme, CommerceHarnessBlockedUrlStream::class);
        }
    }

    function commerce_harness_assert_account(string $currentUser, string $expectedUser): void
    {
        $at = strrpos($currentUser, '@');
        if ($at === false) {
            commerce_harness_fail('connected database account rejected');
        }
        $user = substr($currentUser, 0, $at);
        $host = substr($currentUser, $at + 1);
        if (!hash_equals($expectedUser, $user) || !in_array($host, ['127.0.0.1', 'localhost'], true)) {
            commerce_harness_fail('connected database account rejected');
        }
    }

    function commerce_harness_assert_pdo_identity(PDO $pdo): array
    {
        try {
            $database = $pdo->query('SELECT DATABASE()')->fetchColumn();
            $currentUser = $pdo->query('SELECT CURRENT_USER()')->fetchColumn();
        } catch (Throwable $exception) {
            commerce_harness_fail('connected database identity rejected');
        }
        $expectedDatabase = commerce_harness_input('DB_DATABASE');
        if (!is_string($database) || !is_string($currentUser) || !hash_equals($expectedDatabase, $database)) {
            commerce_harness_fail('connected database identity rejected');
        }
        commerce_harness_assert_account($currentUser, commerce_harness_input('DB_USERNAME'));
        return [
            'database' => $database,
            'account' => $currentUser,
        ];
    }

    function commerce_harness_assert_database_config(array $config): void
    {
        if (($config['default'] ?? '') !== 'mysql' || !is_array($config['connections'] ?? null) || !is_array($config['connections']['mysql'] ?? null)) {
            commerce_harness_fail('database configuration rejected');
        }
        foreach ($config['connections'] as $connection) {
            if (!is_array($connection)) {
                commerce_harness_fail('database configuration rejected');
            }
            if (!empty($connection['url']) || !empty($connection['read']) || !empty($connection['write'])) {
                commerce_harness_fail('database URL override rejected');
            }
        }
        $mysql = $config['connections']['mysql'];
        if (($mysql['driver'] ?? '') !== 'mysql' || ($mysql['host'] ?? '') !== '127.0.0.1') {
            commerce_harness_fail('database configuration rejected');
        }
        if ((string) ($mysql['port'] ?? '') !== commerce_harness_input('DB_PORT')) {
            commerce_harness_fail('database configuration rejected');
        }
        if (($mysql['database'] ?? '') !== commerce_harness_input('DB_DATABASE') || ($mysql['username'] ?? '') !== commerce_harness_input('DB_USERNAME')) {
            commerce_harness_fail('database configuration rejected');
        }
        if (!hash_equals(commerce_harness_input('DB_PASSWORD'), (string) ($mysql['password'] ?? '')) || !empty($mysql['unix_socket'])) {
            commerce_harness_fail('database configuration rejected');
        }
        if (isset($config['redis']) && is_array($config['redis'])) {
            foreach (['default', 'cache'] as $bucket) {
                if (!is_array($config['redis'][$bucket] ?? null)) {
                    continue;
                }
                $host = (string) ($config['redis'][$bucket]['host'] ?? '');
                if ($host !== '' && $host !== '127.0.0.1' && $host !== 'localhost') {
                    commerce_harness_fail('redis host rejected');
                }
            }
        }
        commerce_harness_secondary_targets($config['connections'], 'mysql');
    }

    function commerce_harness_secondary_targets(array $connections, string $default): array
    {
        $names = [];
        foreach ($connections as $name => $connection) {
            if ((string) $name === $default || !is_array($connection)) {
                continue;
            }
            $names[] = (string) $name;
            $host = (string) ($connection['host'] ?? '');
            if ($host !== '' && $host !== '127.0.0.1' && $host !== 'localhost') {
                commerce_harness_fail('secondary database host rejected');
            }
        }
        return $names;
    }

    function commerce_harness_disabled_connection(): array
    {
        return [
            'driver' => 'mysql',
            'url' => null,
            'host' => '127.0.0.1',
            'port' => '1',
            'database' => 'commerce_harness_disabled',
            'username' => 'commerce_harness_disabled',
            'password' => 'commerce_harness_disabled',
            'unix_socket' => '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => null,
        ];
    }

    function commerce_harness_open_identity(): array
    {
        if (!extension_loaded('pdo_mysql')) {
            commerce_harness_fail('pdo_mysql is required');
        }
        $dsn = 'mysql:host=127.0.0.1;port=' . commerce_harness_input('DB_PORT')
            . ';dbname=' . commerce_harness_input('DB_DATABASE') . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, commerce_harness_input('DB_USERNAME'), commerce_harness_input('DB_PASSWORD'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (Throwable $exception) {
            commerce_harness_fail('database connection rejected');
        }
        try {
            return commerce_harness_assert_pdo_identity($pdo);
        } finally {
            $pdo = null;
        }
    }

    function commerce_harness_before_provider_boot(object $app): void
    {
        if (method_exists($app, 'configurationIsCached') && $app->configurationIsCached()) {
            commerce_harness_fail('config cache is present; refusing to continue');
        }
        if (method_exists($app, 'getCachedConfigPath') && is_file((string) $app->getCachedConfigPath())) {
            commerce_harness_fail('config cache is present; refusing to continue');
        }
        $database = $app->make('config')->get('database');
        if (!is_array($database)) {
            commerce_harness_fail('database configuration rejected');
        }
        commerce_harness_assert_database_config($database);
        $config = $app->make('config');
        foreach (commerce_harness_secondary_targets($database['connections'], 'mysql') as $name) {
            $config->set('database.connections.' . $name, commerce_harness_disabled_connection());
        }
        commerce_harness_open_identity();
        commerce_harness_install_url_stream_block();
        $factory = $app->make('Illuminate\\Http\\Client\\Factory');
        if (!is_object($factory) || !method_exists($factory, 'preventStrayRequests')) {
            commerce_harness_fail('HTTP client guard is unavailable');
        }
        $factory->preventStrayRequests();
    }

    function commerce_harness_attach(object $app): void
    {
        static $attached = null;
        if (!$attached instanceof WeakMap) {
            $attached = new WeakMap();
        }
        if (isset($attached[$app])) {
            return;
        }
        $attached[$app] = true;
        $configuration = 'Illuminate\\Foundation\\Bootstrap\\LoadConfiguration';
        $providers = 'Illuminate\\Foundation\\Bootstrap\\RegisterProviders';
        $app->afterBootstrapping($configuration, static function (object $bootstrapped): void {
            $database = $bootstrapped->make('config')->get('database');
            if (!is_array($database)) {
                commerce_harness_fail('database configuration rejected');
            }
            commerce_harness_assert_database_config($database);
            $config = $bootstrapped->make('config');
            foreach (commerce_harness_secondary_targets($database['connections'], 'mysql') as $name) {
                $config->set('database.connections.' . $name, commerce_harness_disabled_connection());
            }
        });
        $app->afterBootstrapping($providers, static function (object $bootstrapped): void {
            commerce_harness_before_provider_boot($bootstrapped);
        });
    }

    function commerce_harness_assert_manifest_shape(array $manifest): void
    {
        if (($manifest['version'] ?? '') !== '2' || ($manifest['harness_id'] ?? '') !== 'bighouz-commerce-harness') {
            commerce_harness_fail('schema manifest is unusable');
        }
        if ((int) ($manifest['baseline_table_count'] ?? 0) !== 118) {
            commerce_harness_fail('schema manifest is unusable');
        }
        $extras = $manifest['extra_tables'] ?? null;
        if (!is_array($extras)) {
            commerce_harness_fail('schema manifest is unusable');
        }
        foreach (['delivery_earning_operations', 'customer_wallet_deposit_requests', 'migrations', 'commerce_harness_marker'] as $name) {
            if (!isset($extras[$name]) || !is_string($extras[$name]) || $extras[$name] === '') {
                commerce_harness_fail('schema manifest is unusable');
            }
        }
    }

    function commerce_harness_reset_decision(?array $marker, array $tables, array $allowlist, string $harnessId, string $version, string $database, string $account): string
    {
        if ($marker === null) {
            return 'unmarked schema cannot be reset';
        }
        if (($marker['harness_id'] ?? '') !== $harnessId || (string) ($marker['manifest_version'] ?? '') !== $version) {
            return 'harness marker rejected';
        }
        if (!in_array((string) ($marker['state'] ?? ''), ['ready', 'incomplete'], true)) {
            return 'harness marker rejected';
        }
        if (!hash_equals($database, (string) ($marker['database_name'] ?? '')) || !hash_equals($account, (string) ($marker['account'] ?? ''))) {
            return 'harness marker rejected';
        }
        foreach ($tables as $table) {
            if (!isset($allowlist[$table])) {
                return 'database contains a table outside the pinned schema';
            }
        }
        return 'allow';
    }

    function commerce_harness_self_expect(string $label, callable $callback): void
    {
        try {
            $callback();
        } catch (CommerceHarnessRejection $rejection) {
            return;
        }
        commerce_harness_fail('guard check accepted an unsafe case: ' . $label);
    }

    function commerce_harness_self_test(): void
    {
        $keys = [
            'COMMERCE_TEST_DB_CONNECTION', 'COMMERCE_TEST_DB_HOST', 'COMMERCE_TEST_DB_PORT',
            'COMMERCE_TEST_DB_DATABASE', 'COMMERCE_TEST_DB_USERNAME', 'COMMERCE_TEST_DB_PASSWORD',
            'COMMERCE_TEST_DB_URL', 'COMMERCE_TEST_DB_SOCKET', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT',
            'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'DB_URL', 'DB_SOCKET', 'DATABASE_URL',
            'APP_CONFIG_CACHE', 'COMMERCE_TEST_NETWORK_ISOLATED', 'COMMERCE_TEST_SCHEMA_FORCE',
        ];
        $saved = [];
        foreach ($keys as $key) {
            $present = false;
            $saved[$key] = [commerce_harness_input($key, $present), $present];
            commerce_harness_clear($key);
        }
        $GLOBALS['COMMERCE_HARNESS_ASSERT'] = true;
        try {
            if (extension_loaded('curl') || function_exists('curl_init')) {
                commerce_harness_fail('test PHP profile still exposes cURL');
            }
            commerce_harness_self_expect('missing input', static function (): void {
                commerce_harness_install_database_env();
            });
            commerce_harness_assign('COMMERCE_TEST_DB_CONNECTION', 'mysql');
            commerce_harness_assign('COMMERCE_TEST_DB_HOST', '127.0.0.1');
            commerce_harness_assign('COMMERCE_TEST_DB_PORT', '3306');
            commerce_harness_assign('COMMERCE_TEST_DB_DATABASE', 'bighouz_commerce_harness');
            commerce_harness_assign('COMMERCE_TEST_DB_USERNAME', 'harness_user');
            commerce_harness_assign('COMMERCE_TEST_DB_PASSWORD', '');
            commerce_harness_self_expect('empty password', static function (): void {
                commerce_harness_install_database_env();
            });
            commerce_harness_assign('COMMERCE_TEST_DB_PASSWORD', 'self-test-only');
            commerce_harness_assign('COMMERCE_TEST_DB_DATABASE', 'bighouz');
            commerce_harness_self_expect('unsafe database', static function (): void {
                commerce_harness_install_database_env();
            });
            commerce_harness_assign('COMMERCE_TEST_DB_DATABASE', 'bighouz_commerce_harness');
            commerce_harness_assign('COMMERCE_TEST_DB_USERNAME', 'root');
            commerce_harness_self_expect('root account', static function (): void {
                commerce_harness_install_database_env();
            });
            commerce_harness_assign('COMMERCE_TEST_DB_USERNAME', 'harness_user');
            commerce_harness_assign('DB_URL', 'mysql://localhost/other');
            commerce_harness_self_expect('database url', static function (): void {
                commerce_harness_install_database_env();
            });
            commerce_harness_clear('DB_URL');
            commerce_harness_install_database_env();
            commerce_harness_assign('APP_CONFIG_CACHE', 'bootstrap/cache/other.php');
            commerce_harness_self_expect('config cache override', static function (): void {
                commerce_harness_assert_no_config_cache(commerce_harness_root());
            });
            commerce_harness_clear('APP_CONFIG_CACHE');
            commerce_harness_self_expect('changed autoload map', static function (): void {
                commerce_harness_validate_myfatoorah_map([
                    '25816eff4fe327907d5e058e7312d09b' => '/vendor/myfatoorah/library/autoload.php',
                    'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa' => '/tmp/myfatoorah/library/autoload.php',
                ]);
            });
            commerce_harness_validate_myfatoorah_map([
                '25816eff4fe327907d5e058e7312d09b' => '/vendor/myfatoorah/library/autoload.php',
            ]);
            $manifest = require __DIR__ . DIRECTORY_SEPARATOR . 'schema-manifest.php';
            commerce_harness_assert_manifest_shape($manifest);
            $broken = $manifest;
            $broken['version'] = '9';
            commerce_harness_self_expect('changed manifest', static function () use ($broken): void {
                commerce_harness_assert_manifest_shape($broken);
            });
            $mysql = [
                'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => '3306',
                'database' => 'bighouz_commerce_harness', 'username' => 'harness_user',
                'password' => 'self-test-only', 'unix_socket' => '',
            ];
            commerce_harness_self_expect('config url override', static function () use ($mysql): void {
                $mysql['url'] = 'mysql://127.0.0.1/bighouz_commerce_harness';
                commerce_harness_assert_database_config([
                    'default' => 'mysql',
                    'connections' => ['mysql' => $mysql],
                ]);
            });
            commerce_harness_assert_database_config([
                'default' => 'mysql',
                'connections' => [
                    'mysql' => $mysql,
                    'sqlite' => ['driver' => 'sqlite', 'database' => 'bighouz_commerce_harness', 'prefix' => ''],
                ],
                'redis' => ['default' => ['host' => '127.0.0.1'], 'cache' => ['host' => '127.0.0.1']],
            ]);
            $targets = commerce_harness_secondary_targets([
                'mysql' => $mysql,
                'sqlite' => ['driver' => 'sqlite', 'database' => 'bighouz_commerce_harness'],
            ], 'mysql');
            if ($targets !== ['sqlite']) {
                commerce_harness_fail('secondary connection was not isolated');
            }
            commerce_harness_self_expect('remote secondary host', static function () use ($mysql): void {
                commerce_harness_secondary_targets([
                    'mysql' => $mysql,
                    'pgsql' => ['driver' => 'pgsql', 'host' => '10.1.1.1', 'database' => 'bighouz_commerce_harness'],
                ], 'mysql');
            });
            commerce_harness_self_expect('wildcard account', static function (): void {
                commerce_harness_assert_account('harness_user@%', 'harness_user');
            });
            commerce_harness_assert_account('harness_user@127.0.0.1', 'harness_user');
            $allow = ['shops' => true, 'commerce_harness_marker' => true];
            if (commerce_harness_reset_decision(null, ['shops'], $allow, 'bighouz-commerce-harness', '2', 'bighouz_commerce_harness', 'harness_user@127.0.0.1') === 'allow') {
                commerce_harness_fail('unmarked schema was accepted for reset');
            }
            $marker = [
                'harness_id' => 'bighouz-commerce-harness', 'manifest_version' => '2', 'state' => 'incomplete',
                'database_name' => 'bighouz_commerce_harness', 'account' => 'harness_user@127.0.0.1',
            ];
            if (commerce_harness_reset_decision($marker, ['shops', 'commerce_harness_marker'], $allow, 'bighouz-commerce-harness', '2', 'bighouz_commerce_harness', 'harness_user@127.0.0.1') !== 'allow') {
                commerce_harness_fail('matching incomplete marker was rejected');
            }
            $wrong = $marker;
            $wrong['manifest_version'] = '1';
            if (commerce_harness_reset_decision($wrong, ['shops'], $allow, 'bighouz-commerce-harness', '2', 'bighouz_commerce_harness', 'harness_user@127.0.0.1') === 'allow') {
                commerce_harness_fail('changed manifest marker was accepted');
            }
            if (commerce_harness_execution_block_reason(true) === null || commerce_harness_execution_block_reason(false) !== null) {
                commerce_harness_fail('network block reason was wrong');
            }
            commerce_harness_assign('COMMERCE_TEST_NETWORK_ISOLATED', 'yes');
            if (commerce_harness_execution_block_reason(false) === null) {
                commerce_harness_fail('network flag was treated as evidence');
            }
            commerce_harness_clear('COMMERCE_TEST_NETWORK_ISOLATED');
            $profile = commerce_harness_php_profile();
            $profileText = file_get_contents($profile);
            if (!is_string($profileText) || preg_match('/^\s*extension\s*=\s*curl\b/mi', $profileText) === 1) {
                commerce_harness_fail('test PHP profile still exposes cURL');
            }
            $scan = commerce_harness_ini_scan_dir();
            if (!is_dir($scan)) {
                commerce_harness_fail('test PHP profile scan directory is missing');
            }
            foreach (glob($scan . DIRECTORY_SEPARATOR . '*.ini') ?: [] as $extraIni) {
                commerce_harness_fail('test PHP profile scan directory is not empty');
            }
            $recorder = new class {
                public array $callbacks = [];

                public function afterBootstrapping(string $bootstrapper, callable $callback): void
                {
                    $this->callbacks[] = [$bootstrapper, $callback];
                }
            };
            commerce_harness_attach($recorder);
            commerce_harness_attach($recorder);
            $registered = array_column($recorder->callbacks, 0);
            if ($registered !== [
                'Illuminate\\Foundation\\Bootstrap\\LoadConfiguration',
                'Illuminate\\Foundation\\Bootstrap\\RegisterProviders',
            ]) {
                commerce_harness_fail('attach registration rejected');
            }
        } finally {
            $GLOBALS['COMMERCE_HARNESS_ASSERT'] = false;
            foreach ($saved as $key => [$value, $present]) {
                if ($present) {
                    commerce_harness_assign($key, $value);
                } else {
                    commerce_harness_clear($key);
                }
            }
        }
    }
}

class CommerceHarnessRejection extends RuntimeException
{
}

class CommerceHarnessBlockedUrlStream
{
    public $context;

    public function stream_open($path, $mode, $options, &$openedPath)
    {
        throw new CommerceHarnessRejection('URL stream blocked');
    }

    public function stream_stat()
    {
        return false;
    }

    public function url_stat($path, $flags)
    {
        return false;
    }
}

if (commerce_harness_input('COMMERCE_HARNESS_PREPEND') === '1') {
    commerce_harness_suppress_myfatoorah(commerce_harness_root());
    commerce_harness_guard_test_process();
    return;
}

if (empty($commerceHarnessLibraryOnly)) {
    commerce_harness_guard_test_process();
}
