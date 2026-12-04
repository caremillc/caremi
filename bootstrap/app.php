<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;
use Careminate\Environment\Loader;
use Careminate\Environment\Repository;
use Careminate\Foundation\Application;
use Careminate\Http\HttpServiceProvider;
use Careminate\Http\ResponseFactory;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\RoutingServiceProvider;

/*
|--------------------------------------------------------------------------
| Create application
|--------------------------------------------------------------------------
*/

$application = new Application(
    dirname(__DIR__)
);

/*
|--------------------------------------------------------------------------
| Load environment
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

$application->register(
    RoutingServiceProvider::class
);

/*
|--------------------------------------------------------------------------
| Register application routes
|--------------------------------------------------------------------------
*/

$container = $application->container();

/** @var Closure(RouterInterface, ResponseFactory): void $routes */
$routes = require $application->basePath()
    . '/routes/web.php';

$routes(
    $container->make(RouterInterface::class),
    $container->make(ResponseFactory::class)
);

/*
|--------------------------------------------------------------------------
| Return application
|--------------------------------------------------------------------------
*/

return $application;
