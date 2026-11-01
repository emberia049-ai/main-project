<?php

// PHPUnit's normal executable loads Composer before the configured bootstrap.
// Run this entry point so the SDK self-updater never executes during tests.
$blockedFunctions = ['curl_exec', 'curl_multi_exec', 'fsockopen', 'pfsockopen', 'stream_socket_client', 'socket_connect'];
foreach ($blockedFunctions as $function) {
    if (function_exists($function)) {
        fwrite(STDERR, "Disable network functions before starting the isolated suite: $function is enabled.\n");
        exit(2);
    }
}
if (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
    fwrite(STDERR, "Start PHP with -d allow_url_fopen=0.\n");
    exit(2);
}

$root = dirname(__DIR__, 2);
$updater = str_replace('\\', '/', $root.'/vendor/myfatoorah/library/autoload.php');
$found = false;
foreach (require $root.'/vendor/composer/autoload_files.php' as $identifier => $path) {
    if (str_replace('\\', '/', $path) === $updater) {
        // Skip this one executable Composer file; retain normal class loading.
        $GLOBALS['__composer_autoload_files'][$identifier] = true;
        $found = true;
    }
}
if (!$found) {
    fwrite(STDERR, "The Composer updater mapping changed; review isolation before running.\n");
    exit(2);
}

define('BIGHOUZ_ISOLATED_RUNNER', true);
require $root.'/vendor/phpunit/phpunit/phpunit';
