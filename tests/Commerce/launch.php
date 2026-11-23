<?php

declare(strict_types=1);

/**
 * Process entry for the commerce harness.
 * The MyFatoorah autoload file is marked before Composer loads.
 * A process that loaded cURL restarts under tests/Commerce/php-cli.ini before Composer.
 */

$commerceHarnessLibraryOnly = true;
require __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';

$launchArguments = $_SERVER['argv'] ?? [];
array_shift($launchArguments);
commerce_harness_reexec_profile(__FILE__, $launchArguments);

try {
    $arguments = $launchArguments;
    if ($arguments === ['--self-test']) {
        commerce_harness_self_test();
        fwrite(STDOUT, "commerce harness: guard checks passed\n");
        exit(0);
    }

    $root = commerce_harness_root();
    commerce_harness_suppress_myfatoorah($root);
    foreach ($arguments as $argument) {
        if (!is_string($argument)) {
            commerce_harness_fail('invalid launcher argument');
        }
        if (
            str_starts_with($argument, '--configuration')
            || str_starts_with($argument, '--bootstrap')
            || $argument === '--no-configuration'
            || $argument === '-c'
            || str_starts_with($argument, '-c=')
        ) {
            commerce_harness_fail('the commerce launcher does not accept configuration overrides');
        }
        if (preg_match('/COMMERCE_TEST_|DB_PASSWORD|DB_USERNAME|DB_URL|DB_DATABASE/i', $argument)) {
            commerce_harness_fail('credentials must be process inputs, not arguments');
        }
    }

    commerce_harness_guard_test_process();
    commerce_harness_assert_execution_allowed();

    $autoload = $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    $phpunit = $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'phpunit' . DIRECTORY_SEPARATOR . 'phpunit' . DIRECTORY_SEPARATOR . 'phpunit';
    if (!is_file($autoload) || !is_file($phpunit)) {
        commerce_harness_fail('PHPUnit entry script is missing');
    }
    require $autoload;

    array_unshift($arguments, '--configuration=' . $root . DIRECTORY_SEPARATOR . 'phpunit.commerce.xml');
    array_unshift($arguments, $phpunit);
    $_SERVER['argv'] = $arguments;
    require $phpunit;
} catch (CommerceHarnessRejection $rejection) {
    fwrite(STDERR, 'commerce harness: ' . $rejection->getMessage() . PHP_EOL);
    exit(1);
}
