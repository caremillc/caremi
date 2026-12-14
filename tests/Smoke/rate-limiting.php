<?php

declare(strict_types=1);

use Careminate\RateLimiting\RateLimit;
use Careminate\RateLimiting\RateLimiter;
use Careminate\RateLimiting\Store\ArrayStore;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$store = new ArrayStore();
$limiter = new RateLimiter($store, static fn (): int => 1000);
$limit = new RateLimit(2, 60);
if (!$limiter->consume('example', $limit)->allowed || !$limiter->consume('example', $limit)->allowed) {
    throw new RuntimeException('Premature rejection.');
}
$result = $limiter->consume('example', $limit);
if ($result->allowed || $result->retryAfter !== 60) {
    throw new RuntimeException('Limit not enforced.');
}
$later = new RateLimiter($store, static fn (): int => 1060);
if (!$later->consume('example', $limit)->allowed) {
    throw new RuntimeException('Window did not expire.');
}
echo 'Rate limiting smoke test passed.', PHP_EOL;
