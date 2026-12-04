<?php

declare(strict_types=1);

use Careminate\Foundation\Application;

$application = new Application(
    dirname(__DIR__)
);

/*
|--------------------------------------------------------------------------
| Initialize application configuration
|--------------------------------------------------------------------------
*/

$application->config()->set(
    'app',
    [
        'name' => 'Careminate',
        'environment' => 'development',
        'debug' => false,
        'timezone' => 'UTC',
    ]
);

/*
|--------------------------------------------------------------------------
| Register service providers
|--------------------------------------------------------------------------
|
| Register framework and application providers here.
|
*/

/*
|--------------------------------------------------------------------------
| Return the application
|--------------------------------------------------------------------------
*/

return $application;
