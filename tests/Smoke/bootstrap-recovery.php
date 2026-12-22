<?php

declare(strict_types=1);

use App\Http\Controllers\Download\DownloadController;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Deployment\MaintenanceMode;
use Careminate\Health\Http\HealthController;
use Careminate\Http\Contract\KernelInterface;
use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Localization\Contract\TranslatorInterface;
use Careminate\RateLimiting\Contract\RateLimitStoreInterface;
use Careminate\RateLimiting\Store\ArrayStore;
use Careminate\Scheduling\Schedule;
use Careminate\Validation\Contract\ValidatorInterface;

if (PHP_SAPI !== 'cli') {
    exit(2);
}

$base = dirname(__DIR__, 2);
require $base.'/vendor/autoload.php';

function requireRecovery(bool $pass, string $description): void
{
    if (!$pass) {
        throw new RuntimeException('FAIL: '.$description);
    }
    echo 'PASS: '.$description.PHP_EOL;
}

// Dedicated CLI process, no production DB, mail or worker operations.
foreach ([
    'APP_ENV' => 'testing',
    'APP_DEBUG' => 'false',
    'APP_LOCALE' => 'ar',
    'APP_FALLBACK_LOCALE' => 'en',
    'MAIL_MAILER' => 'array',
    'CACHE_STORE' => 'array',
    'DB_CONNECTION' => 'audit-unconfigured',
    'APP_PREVIOUS_KEYS' => '{}',
    'APP_KEY' => '',
    'PRIVATE_UPLOAD_ROOT' => 'storage/private',
] as $name => $value) {
    putenv($name.'='.$value);
}

$application = require $base.'/bootstrap/app.php';
$c = $application->container();
$application->boot();
requireRecovery($application->isBooted(), 'Application boots with configured environment');
requireRecovery($application->config()->get('app.environment') === 'testing', 'Loaded environment used');
requireRecovery($application->config()->get('uploads.root') === $application->basePath().DIRECTORY_SEPARATOR.'storage/private', 'Upload path anchored to application root');
requireRecovery($c->make(ValidatorInterface::class) instanceof ValidatorInterface, 'Validation provider registered');
requireRecovery($c->make(TranslatorInterface::class)->translate('messages.welcome', ['name' => 'Careminate']) === 'مرحبًا بك في Careminate', 'Default locale is loaded before provider registration');
requireRecovery(class_exists(DownloadController::class) && class_exists(HealthController::class), 'Route targets autoload');
requireRecovery(count($c->make(Schedule::class)->tasks()) === 3, 'All three scheduled tasks registered');
requireRecovery($c->make(ConnectionManagerInterface::class) instanceof ConnectionManagerInterface, 'Database manager binding resolves without a connection');

$tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'careminate-audit-'.bin2hex(random_bytes(12));
if (!mkdir($tmp, 0700)) {
    throw new RuntimeException('Cannot create isolated maintenance directory.');
}
try {
    $maintenance = new MaintenanceMode($tmp);
    $c->instance(MaintenanceMode::class, $maintenance);
    $c->instance(RateLimitStoreInterface::class, new ArrayStore());
    $kernel = $c->make(KernelInterface::class);
    $requests = $c->make(RequestFactoryInterface::class);
    $live = $kernel->handle($requests->create('GET', 'http://localhost/health/live'));
    requireRecovery($live->getStatusCode() === 200 && json_decode((string) $live->getBody(), true, 16, JSON_THROW_ON_ERROR) === ['status' => 'alive'], 'Health liveness route');
    requireRecovery($live->getHeaderLine('Cache-Control') === 'no-store', 'Liveness is not cached');
    $missing = $kernel->handle($requests->create('GET', 'http://localhost/audit/missing'));
    requireRecovery($missing->getStatusCode() === 404 && $missing->getHeaderLine('X-Frame-Options') === 'DENY', 'Security headers on routed errors');
    $oversized = $kernel->handle($requests->create('POST', 'http://localhost/api/v1/users')->withHeader('Content-Length', '1048577'));
    requireRecovery($oversized->getStatusCode() === 413, 'API rejects oversized framing');
    $ready = $kernel->handle($requests->create('GET', 'http://localhost/health/ready'));
    requireRecovery($ready->getStatusCode() === 503, 'Readiness fails closed with unavailable database');
    $maintenance->enable();
    $blocked = $kernel->handle($requests->create('GET', 'http://localhost/health/live'));
    requireRecovery($blocked->getStatusCode() === 503 && $blocked->getHeaderLine('Retry-After') === '60', 'Maintenance gate uses isolated marker');
} finally {
    if (isset($maintenance)) {
        $maintenance->disable();
    }
    rmdir($tmp);
}
echo "Bootstrap recovery smoke test passed.\n";
