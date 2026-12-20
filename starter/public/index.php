<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Server\RequestHandlerInterface;

ini_set('display_errors', '0');
try {
    require dirname(__DIR__).'/vendor/autoload.php';
    $application = require dirname(__DIR__).'/bootstrap/app.php';
    $factory = new Psr17Factory();
    $request = (new ServerRequestCreator($factory, $factory, $factory, $factory))->fromGlobals();
    $response = $application->container()->make(RequestHandlerInterface::class)->handle($request);
    // Resolve the fixed JSON response before emitting any headers.
    $body = $request->getMethod() === 'HEAD' ? '' : (string) $response->getBody();
    http_response_code($response->getStatusCode());
    foreach ($response->getHeaders() as $name => $values) {
        foreach ($values as $value) {
            header($name.': '.$value, false);
        }
    }
    echo $body;
} catch (Throwable) {
    error_log('Careminate starter bootstrap failed.');
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
            echo '{"message":"Internal server error."}';
        }
    }
}
