<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;
use Careminate\Environment\Loader;
use Careminate\Environment\Repository;
use Careminate\Foundation\Application;

$application = new Application(
    dirname(__DIR__)
);

/*
|--------------------------------------------------------------------------
| Load the application environment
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
| Load application configuration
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
| Register service providers
|--------------------------------------------------------------------------
*/

// Framework and application providers will be registered here.

/*
|--------------------------------------------------------------------------
| Return the application
|--------------------------------------------------------------------------
*/

return $application;
