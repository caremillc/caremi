<?php

declare(strict_types=1);

use App\Http\MiddlewareHandler;
use App\Http\StarterHandler;
use Careminate\Deployment\ProductionGuard;
use Careminate\Environment\Contract\RepositoryInterface;
use Careminate\Environment\Loader;
use Careminate\Environment\Repository;
use Careminate\Foundation\Application;
use Careminate\Health\Check\EnvironmentCheck;
use Careminate\Health\Check\FilesystemCheck;
use Careminate\Health\HealthManager;
use Careminate\Health\Http\HealthController;
use Careminate\Http\Middleware\SecurityHeadersMiddleware;
use Careminate\Http\ResponseFactory;
use Careminate\Security\Http\UnhandledExceptionMiddleware;
use Careminate\Security\Logging\SecurityEventLogger;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\AbstractLogger;

$application = new Application(dirname(__DIR__));
$environment = (new Loader())->load($application->basePath());
$container = $application->container();
$container->instance(Repository::class, $environment);
$container->instance(RepositoryInterface::class, $environment);
$config = require $application->basePath().'/config/app.php';
$application->config()->set('app', $config($environment));
(new ProductionGuard($application->config()))->enforce();

$factory = new Psr17Factory();
$responses = new ResponseFactory($factory, $factory);
$health = new HealthManager();
$health->register('runtime', static fn () => new EnvironmentCheck(['json']));
$health->register('storage', static fn () => new FilesystemCheck($application->basePath().'/storage'));
$logger = new class extends AbstractLogger {
    public function log($level, string|Stringable $message, array $context = []): void
    {
        // Fixed message only; never include exception details or request data.
        error_log('Careminate starter security event.');
    }
};
$handler = new MiddlewareHandler(
    new SecurityHeadersMiddleware(),
    new MiddlewareHandler(
        new UnhandledExceptionMiddleware($responses, new SecurityEventLogger($logger)),
        new StarterHandler($responses, new HealthController($health, $responses)),
    ),
);
$container->instance(RequestHandlerInterface::class, $handler);
$application->boot();

return $application;
