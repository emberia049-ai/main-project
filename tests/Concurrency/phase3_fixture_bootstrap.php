<?php

// Dedicated local fixture only. Never read application configuration or .env.
// Contenders are spawned with network functions disabled via -d disable_functions.
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';
$_ENV['DEMO_MODE'] = $_SERVER['DEMO_MODE'] = 'Off';
putenv('DEMO_MODE=Off');
$root = dirname(__DIR__, 2);
foreach (require $root.'/vendor/composer/autoload_files.php' as $id => $file) {
    if (str_replace('\\', '/', $file) === str_replace('\\', '/', $root.'/vendor/myfatoorah/library/autoload.php')) {
        $GLOBALS['__composer_autoload_files'][$id] = true;
    }
}
require $root.'/vendor/autoload.php';

function phase3FixtureApplication(): Illuminate\Foundation\Application
{
    $database = getenv('BIGHOUZ_FIXTURE_DATABASE');
    $username = getenv('BIGHOUZ_FIXTURE_USER');
    if (!preg_match('/^bighouz_p3c_[a-f0-9]{8}$/', $database ?: '') || !preg_match('/^bh_p3c_[a-f0-9]{8}$/', $username ?: '')) {
        throw new RuntimeException('Missing dedicated fixture connection; refusing fallback.');
    }
    $app = new Illuminate\Foundation\Application(dirname(__DIR__, 2));
    $app->instance('config', new Illuminate\Config\Repository());
    Illuminate\Support\Facades\Facade::setFacadeApplication($app);
    $capsule = new Illuminate\Database\Capsule\Manager($app);
    $capsule->addConnection(['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => (int) (getenv('BIGHOUZ_FIXTURE_PORT') ?: 3306),
        'database' => $database, 'username' => $username, 'password' => getenv('BIGHOUZ_FIXTURE_PASSWORD'),
        'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '', 'strict' => true]);
    $capsule->bootEloquent();
    $app->instance('db', $capsule->getDatabaseManager());
    Illuminate\Database\Eloquent\Model::setConnectionResolver($capsule->getDatabaseManager());
    $translator = new Illuminate\Translation\Translator(new Illuminate\Translation\ArrayLoader(), 'en');
    $app->instance('translator', $translator);
    $app->instance('validator', new Illuminate\Validation\Factory($translator, $app));
    $capsule->getConnection()->statement('SET SESSION innodb_lock_wait_timeout=15');

    return $app;
}
