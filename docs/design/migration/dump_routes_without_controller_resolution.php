<?php

// Enumerate Laravel's registered route metadata without resolving controllers.
// This avoids controller constructors that read settings or have side effects.

require __DIR__ . '/../../../vendor/autoload.php';

$app = require __DIR__ . '/../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$rows = [];
foreach ($app['router']->getRoutes() as $route) {
    $action = $route->getAction();
    $rows[] = [
        'methods' => array_values($route->methods()),
        'uri' => $route->uri(),
        'name' => $route->getName(),
        'action' => $route->getActionName(),
        'middleware' => array_values((array) ($action['middleware'] ?? [])),
        'domain' => $route->getDomain(),
        'wheres' => $route->wheres,
        'defaults' => $route->defaults,
        'parameters' => $route->parameterNames(),
    ];
}

echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
