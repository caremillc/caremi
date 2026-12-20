<?php

declare(strict_types=1);

use App\Authentication\AccountIdentityResolver;
use App\Events\ReportGenerated;
use App\Health\ReportsStorageCheck;
use App\Http\Middleware\ResponseHeaderMiddleware;
use App\Notification\AccountRecipientResolver;
use App\Providers\AccountAuthenticationServiceProvider;
use App\Providers\AccountAuthorizationServiceProvider;
use App\Providers\ApplicationEventServiceProvider;
use App\Providers\ApplicationQueueServiceProvider;
use App\Providers\ApplicationSchedulingServiceProvider;
use App\Providers\ObserverServiceProvider;
use App\Providers\PrivateUploadServiceProvider;
use App\Scheduling\MaintenanceTask;
use Careminate\Authentication\AuthenticationServiceProvider;
use Careminate\Authorization\AuthorizationServiceProvider;
use Careminate\Cache\CacheServiceProvider;
use Careminate\Console\ConsoleServiceProvider;
use Careminate\Controller\ControllerServiceProvider;
use Careminate\Database\DatabaseServiceProvider;
use Careminate\Database\Migration\MigrationServiceProvider;
use Careminate\Database\ORM\ORMServiceProvider;
use Careminate\Deployment\DeploymentServiceProvider;
use Careminate\Deployment\Http\MaintenanceMiddleware;
use Careminate\Encryption\EncryptionServiceProvider;
use Careminate\Environment\Contract\RepositoryInterface;
use Careminate\Environment\Loader;
use Careminate\Environment\Repository;
use Careminate\Event\Contract\EventDispatcherInterface;
use Careminate\Event\EventServiceProvider;
use Careminate\Exception\ExceptionServiceProvider;
use Careminate\Filesystem\FilesystemServiceProvider;
use Careminate\Filesystem\Upload\PrivateUploadStorage;
use Careminate\Foundation\Application;
use Careminate\Health\HealthManager;
use Careminate\Health\HealthServiceProvider;
use Careminate\Http\Cookie\CookieServiceProvider;
use Careminate\Http\HttpServiceProvider;
use Careminate\Http\KernelServiceProvider;
use Careminate\Http\Middleware\Contract\PipelineInterface;
use Careminate\Http\Middleware\ExceptionHandlingMiddleware;
use Careminate\Http\Middleware\MiddlewareServiceProvider;
use Careminate\Http\Middleware\RequestSizePolicy;
use Careminate\Http\Middleware\SecurityHeadersMiddleware;
use Careminate\Http\ResponseFactory;
use Careminate\Localization\Http\LocaleMiddleware;
use Careminate\Localization\LocalizationServiceProvider;
use Careminate\Log\LogServiceProvider;
use Careminate\Mail\MailServiceProvider;
use Careminate\Notification\Contract\RecipientResolverInterface;
use Careminate\Notification\NotificationServiceProvider;
use Careminate\Queue\QueueServiceProvider;
use Careminate\RateLimiting\Contract\RateLimiterInterface;
use Careminate\RateLimiting\Http\ClientIdentifier;
use Careminate\RateLimiting\Http\ThrottleMiddleware;
use Careminate\RateLimiting\RateLimit;
use Careminate\RateLimiting\RateLimitingServiceProvider;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\RoutingServiceProvider;
use Careminate\Scheduling\Frequency;
use Careminate\Scheduling\Schedule;
use Careminate\Scheduling\ScheduledTask;
use Careminate\Scheduling\SchedulingServiceProvider;
use Careminate\Security\Csrf\CsrfServiceProvider;
use Careminate\Session\Contract\IdentityResolverInterface;
use Careminate\Session\SessionOptions;
use Careminate\Session\SessionServiceProvider;
use Careminate\View\ViewServiceProvider;
use Psr\Container\ContainerInterface;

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

/**
 * check if the application is running in production mode and enforce security checks
 */
if (PHP_SAPI !== 'cli') {
    (new \Careminate\Deployment\ProductionGuard(
        $application->config()
    ))->enforce();
}

/**
 * add notification
 */
$application->config()->set(
    'notifications',
    require $application->basePath()
        . '/config/notifications.php'
);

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

/**
 * uploads
 */
$uploadConfig = (
    require $basePath . '/config/uploads.php'
)($environment);

$config->set('uploads', $uploadConfig);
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

/** Session Configuration */
$sessionConfig = (
    require $basePath . '/config/session.php'
)($environment);

$config->set('session', $sessionConfig);

// cache 
$cacheConfig = (
    require $basePath . '/config/cache.php'
)($environment);

$config->set('cache', $cacheConfig);

// key 
$encryptionConfig = (
    require $basePath . '/config/encryption.php'
)($environment);

$config->set(
    'encryption',
    $encryptionConfig
);

/**
 *  @var Closure(RepositoryInterface): array<string, mixed> $deployment 
 */
$deployment = require $application->basePath()
    . '/config/deployment.php';

$application->config()->set(
    'deployment',
    $deployment($environment)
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
    CookieServiceProvider::class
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
    AuthenticationServiceProvider::class
);

$application->register(
    AccountAuthenticationServiceProvider::class
);

$application->register(
    AuthorizationServiceProvider::class
);

$application->register(
    AccountAuthorizationServiceProvider::class
);

$application->register(
    SessionServiceProvider::class
);


$application->register(
    CsrfServiceProvider::class
);

$application->register(
    RateLimitingServiceProvider::class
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


$container->alias(
    IdentityResolverInterface::class,
    AccountIdentityResolver::class
);

$application->register(
    CacheServiceProvider::class
);

$application->register(
    EncryptionServiceProvider::class
);

$application->register(
    ViewServiceProvider::class
);

$application->register(
    EventServiceProvider::class
);

$application->register(
    QueueServiceProvider::class
);

$application->register(
    ApplicationQueueServiceProvider::class
);

$application->register(
    ApplicationEventServiceProvider::class
);

$application->register(
    MailServiceProvider::class
);

$application->register(
    NotificationServiceProvider::class
);
$application->register(
    SchedulingServiceProvider::class
);

$application->register(
    ApplicationSchedulingServiceProvider::class
);

$application->register(
    LocalizationServiceProvider::class
);

$application->register(
    HealthServiceProvider::class
);
$application->register(
    DeploymentServiceProvider::class
);

$application->register(
    PrivateUploadServiceProvider::class
);

/**
 * After registering SessionServiceProvider, and before resolving SessionManager, override the default options instance:
 */
$container->instance(
    SessionOptions::class,
    new SessionOptions(
        name: $sessionConfig['name'],
        secure: $sessionConfig['secure'],
        idleSeconds: $sessionConfig['idle_seconds'],
        absoluteSeconds: $sessionConfig['absolute_seconds']
    )
);

$container->instance(
    RequestSizePolicy::class,
    new RequestSizePolicy(
        maxBytes: 1048576
    )
);

// notification
$container->alias(
    RecipientResolverInterface::class,
    AccountRecipientResolver::class
);

$container->singleton(
    'middleware.throttle.api',
    static function (
        ContainerInterface $container
    ): ThrottleMiddleware {
        $limiter = $container->get(
            RateLimiterInterface::class
        );

        $responses = $container->get(
            ResponseFactory::class
        );

        if (
            !$limiter instanceof RateLimiterInterface
            || !$responses instanceof ResponseFactory
        ) {
            throw new LogicException(
                'Invalid rate limiter configuration.'
            );
        }

        return new ThrottleMiddleware(
            $limiter,
            $responses,
            new ClientIdentifier(),
            'api',
            new RateLimit(60, 60)
        );
    }
);

/** Application event execution
 * After application boot:
 */
$dispatcher = $application
    ->container()
    ->make(EventDispatcherInterface::class);

$dispatcher->dispatch(
    new ReportGenerated('report-001')
);

/**
 *  mail 
 */
$mailConfig = (
    require $basePath . '/config/mail.php'
)($environment);

$config->set(
    'mail',
    $mailConfig
);
/**
 * 
 */
$storage = $container->make(
    PrivateUploadStorage::class
);
/**
 * register scheduling
 */
$schedule = $container->make(
    Schedule::class
);
$schedule->add(
    new ScheduledTask(
        'maintenance.daily',

        Frequency::dailyAt(
            2,
            0,
            'Asia/Dubai'
        ),

        MaintenanceTask::class
    )
);

/**
 * localization
 */
$localizationConfig = (
    require $basePath . '/config/localization.php'
)($environment);

$config->set(
    'localization',
    $localizationConfig
);

/**
 * Register the check during an application service provider's boot phase:

 */
$manager = $this->container()
    ->make(HealthManager::class);

$path = $this->application()
    ->basePath() . '/storage/reports';

$manager->register(
    'reports.storage',

    static fn (): ReportsStorageCheck =>
        new ReportsStorageCheck($path),

    critical: false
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

$pipeline->pipe(
    LocaleMiddleware::class
);

$pipeline->pipe(
    MaintenanceMiddleware::class
);

$pipeline->pipe(
    SecurityHeadersMiddleware::class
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
