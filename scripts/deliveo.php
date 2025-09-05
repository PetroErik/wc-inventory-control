<?php

require_once __DIR__ . '/../vendor/autoload.php';

$force = false;

if (PHP_SAPI === 'cli') {
    if (isset($argv[1])) {
        $input = strtolower($argv[1]);
        $force = in_array($input, ['1', 'true', 'yes', 'on'], true);
    }
}

\App\InventoryControlExecutor::create('deliveo')->execute($force);