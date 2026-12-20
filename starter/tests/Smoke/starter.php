<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Server\RequestHandlerInterface;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$application = require dirname(__DIR__, 2).'/bootstrap/app.php';
$handler = $application->container()->make(RequestHandlerInterface::class);
$factory = new Psr17Factory();
foreach ([
    ['GET', '/', 200, 'application', 'Careminate Starter'],
    ['GET', '/health/live', 200, 'status', 'alive'],
    ['GET', '/health/ready', 200, 'status', 'healthy'],
    ['HEAD', '/health/live', 200, 'status', 'alive'],
    ['GET', '/missing', 404, 'message', 'Not found.'],
    ['POST', '/', 405, 'message', 'Method not allowed.'],
] as [$method, $path, $status, $key, $value]) {
    $response = $handler->handle($factory->createServerRequest($method, 'http://localhost'.$path));
    $data = json_decode((string) $response->getBody(), true, 16, JSON_THROW_ON_ERROR);
    if ($response->getStatusCode() !== $status
        || ($data[$key] ?? null) !== $value
        || $response->getHeaderLine('Cache-Control') !== 'no-store'
        || $response->getHeaderLine('X-Content-Type-Options') !== 'nosniff'
        || ($status === 405 && $response->getHeaderLine('Allow') !== 'GET, HEAD')) {
        throw new RuntimeException('Failed: '.$method.' '.$path);
    }
    echo "PASS: $method $path\n";
}
echo "Starter handler smoke test passed.\n";
