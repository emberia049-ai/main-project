<?php

require_once dirname(__DIR__, 2).'/vendor/autoload.php';

$appConfig = require dirname(__DIR__, 2).'/config/app.php';
if (!empty($appConfig['aliases'])) {
    foreach ($appConfig['aliases'] as $alias => $facade) {
        if (!class_exists($alias) && class_exists($facade)) {
            class_alias($facade, $alias);
        }
    }
}
if (!class_exists('QrCode') && class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
    class_alias(\SimpleSoftwareIO\QrCode\Facades\QrCode::class, 'QrCode');
}



