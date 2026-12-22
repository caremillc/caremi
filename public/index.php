<?php

declare(strict_types=1);

use Careminate\Foundation\Application;
use Careminate\Http\Contract\KernelInterface;

ini_set('display_errors', '0');

try {
    require dirname(__DIR__).'/vendor/autoload.php';

    /** @var Application $application */
    $application = require dirname(__DIR__).'/bootstrap/app.php';
    $application->container()->make(KernelInterface::class)->run();
} catch (Throwable) {
    // Bootstrap, request capture or emission can fail outside the middleware.
    error_log('Careminate HTTP initialization or emission failed.');
    if (!headers_sent()) {
        header_remove();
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
