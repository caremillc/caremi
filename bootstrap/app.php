<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;
use Careminate\Environment\Loader;
use Careminate\Environment\Repository;
use Careminate\Foundation\Application;
use Careminate\Http\HttpServiceProvider;

/*
|--------------------------------------------------------------------------
| Create the application
|--------------------------------------------------------------------------
*/

$application = new Application(
    dirname(__DIR__)
);

/*
|--------------------------------------------------------------------------
| Load environment variables
|--------------------------------------------------------------------------
*/

$environment = new Loader()->load(
    $application->basePath()
);

$application->container()->instance(
    Repository::class,
    $environment
);

/*
|--------------------------------------------------------------------------
| Load configuration
|--------------------------------------------------------------------------
*/

/** @var Closure(RepositoryInterface): array<string, mixed> $configuration */
$configuration = require $application->basePath()
    . '/config/app.php';

$application->config()->set(
    'app',
    $configuration($environment)
);

/*
|--------------------------------------------------------------------------
| Register framework service providers
|--------------------------------------------------------------------------
*/

$application->register(
    HttpServiceProvider::class
);

/*
|--------------------------------------------------------------------------
| Return the application
|--------------------------------------------------------------------------
*/

return $application;
