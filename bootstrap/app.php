<?php

declare(strict_types=1);

use App\Http\Middleware\ResponseHeaderMiddleware;
use Careminate\Environment\Contract\RepositoryInterface;
use Careminate\Environment\Loader;
use Careminate\Environment\Repository;
use Careminate\Foundation\Application;
use Careminate\Http\HttpServiceProvider;
use Careminate\Http\KernelServiceProvider;
use Careminate\Http\Middleware\Contract\PipelineInterface;
use Careminate\Http\Middleware\MiddlewareServiceProvider;
use Careminate\Http\ResponseFactory;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\RoutingServiceProvider;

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

$application->register(
    RoutingServiceProvider::class
);

$application->register(
    MiddlewareServiceProvider::class
);

$application->register(
    KernelServiceProvider::class
);

/*
|--------------------------------------------------------------------------
| Resolve the application container
|--------------------------------------------------------------------------
*/

$container = $application->container();

/*
|--------------------------------------------------------------------------
| Register global middleware
|--------------------------------------------------------------------------
*/

$pipeline = $container->make(
    PipelineInterface::class
);

$pipeline->pipe(
    ResponseHeaderMiddleware::class
);

/*
|--------------------------------------------------------------------------
| Register application routes
|--------------------------------------------------------------------------
*/

/** @var Closure(RouterInterface, ResponseFactory): void $routes */
$routes = require $application->basePath()
    . '/routes/web.php';

$routes(
    $container->make(RouterInterface::class),
    $container->make(ResponseFactory::class)
);

/*
|--------------------------------------------------------------------------
| Return the application
|--------------------------------------------------------------------------
*/

return $application;