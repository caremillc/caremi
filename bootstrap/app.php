<?php

declare(strict_types=1);

use App\Http\Middleware\ResponseHeaderMiddleware;
use Careminate\Controller\ControllerServiceProvider;
use Careminate\Environment\Contract\RepositoryInterface;
use Careminate\Environment\Loader;
use Careminate\Environment\Repository;
use Careminate\Exception\ExceptionServiceProvider;
use Careminate\Foundation\Application;
use Careminate\Http\HttpServiceProvider;
use Careminate\Http\KernelServiceProvider;
use Careminate\Http\Middleware\Contract\PipelineInterface;
use Careminate\Http\Middleware\ExceptionHandlingMiddleware;
use Careminate\Http\Middleware\MiddlewareServiceProvider;
use Careminate\Http\ResponseFactory;
use Careminate\Log\LogServiceProvider;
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
| Load logging configuration
|--------------------------------------------------------------------------
*/

/** @var Closure(RepositoryInterface, string): array<string, mixed> $logging */
$logging = require $application->basePath()
    . '/config/logging.php';

$application->config()->set(
    'logging',
    $logging(
        $environment,
        $application->basePath()
    )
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
    LogServiceProvider::class
);

$application->register(
    ExceptionServiceProvider::class
);

$application->register(
    ControllerServiceProvider::class
);

$application->register(
    KernelServiceProvider::class
);

/*
|--------------------------------------------------------------------------
| Resolve application container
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

$pipeline->pipe(
    ExceptionHandlingMiddleware::class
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
| Return application
|--------------------------------------------------------------------------
*/

return $application;
