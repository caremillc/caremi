<?php

declare(strict_types=1);

use Careminate\Foundation\Application;

require dirname(__DIR__) . '/vendor/autoload.php';

/** @var Application $application */
$application = require dirname(__DIR__)
    . '/bootstrap/app.php';

$application->boot();

$name = $application->config()->get(
    'app.name',
    'Careminate'
);

if (!is_string($name)) {
    $name = 'Careminate';
}

http_response_code(200);

header('Content-Type: text/plain; charset=UTF-8');

echo sprintf(
    '%s Framework is running.',
    $name
);