<?php

declare(strict_types=1);

use Careminate\Http\Cookie\CookieFactory;
use Careminate\Http\Cookie\CookieJar;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$factory = new CookieFactory(static fn (): int => 1000);
$jar = new CookieJar();
$cookie = $factory->create('__Host-preference', 'en', 60);
$deleted = $factory->expire('__Host-preference');
$request = (new ServerRequest('GET', '/'))->withCookieParams(['__Host-preference' => 'en']);
$response = $jar->attach(new Response(), $cookie, $factory->create('theme', 'dark'));
if ($jar->get($request, '__Host-preference') !== 'en' || count($response->getHeader('Set-Cookie')) !== 2 || !str_contains($deleted->toHeader(), 'Max-Age=0') || !str_contains($cookie->toHeader(), 'Max-Age=60')) {
    throw new RuntimeException('Cookie smoke test failed.');
}
echo 'Cookie smoke test passed.', PHP_EOL;
