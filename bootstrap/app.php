<?php

declare(strict_types=1);

use App\Http\Middleware\ResponseHeaderMiddleware;
use App\Providers\ObserverServiceProvider;
use Careminate\Console\ConsoleServiceProvider;
use Careminate\Controller\ControllerServiceProvider;
use Careminate\Database\DatabaseServiceProvider;
use Careminate\Database\Migration\MigrationServiceProvider;
use Careminate\Database\ORM\ORMServiceProvider;
use Careminate\Environment\Contract\RepositoryInterface;
use Careminate\Environment\Loader;
use Careminate\Environment\Repository;
use Careminate\Exception\ExceptionServiceProvider;
use Careminate\Filesystem\FilesystemServiceProvider;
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

$basePath = $application->basePath();

$container = $application->container();

$config = $application->config();

/*
|--------------------------------------------------------------------------
| Load environment
|--------------------------------------------------------------------------
*/

$environment = new Loader()->load(
    $basePath
);

$container->instance(
    Repository::class,
    $environment
);

/*
|--------------------------------------------------------------------------
| Load application configuration
|--------------------------------------------------------------------------
*/

/** @var Closure(RepositoryInterface): array<string, mixed> $configuration */
$configuration = require $basePath
    . '/config/app.php';

$config->set(
    'app',
    $configuration($environment)
);

/*
|--------------------------------------------------------------------------
| Load logging configuration
|--------------------------------------------------------------------------
*/

/** @var Closure(RepositoryInterface, string): array<string, mixed> $logging */
$logging = require $basePath
    . '/config/logging.php';

$config->set(
    'logging',
    $logging($environment, $basePath)
);

/*
|--------------------------------------------------------------------------
| Load filesystem configuration
|--------------------------------------------------------------------------
*/

/** @var Closure(RepositoryInterface, string): array<string, mixed> $filesystems */
$filesystems = require $basePath
    . '/config/filesystems.php';

$config->set(
    'filesystems',
    $filesystems($environment, $basePath)
);

/*
|--------------------------------------------------------------------------
| Load database configuration
|--------------------------------------------------------------------------
*/

/** @var Closure(RepositoryInterface, string): array<string, mixed> $database */
$database = require $basePath
    . '/config/database.php';

$config->set(
    'database',
    $database($environment, $basePath)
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
    FilesystemServiceProvider::class
);

$application->register(
    DatabaseServiceProvider::class
);

$application->register(
    MigrationServiceProvider::class
);

$application->register(
    ORMServiceProvider::class
);

$application->register(
    ObserverServiceProvider::class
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

$application->register(
    ConsoleServiceProvider::class
);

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
$routes = require $basePath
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
