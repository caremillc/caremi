<?php

declare(strict_types=1);

use Careminate\Foundation\Application;
use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\ResponseFactory;

/*
|--------------------------------------------------------------------------
| Register Composer autoloader
|--------------------------------------------------------------------------
*/

require dirname(__DIR__) . '/vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Bootstrap the application
|--------------------------------------------------------------------------
*/

/** @var Application $application */
$application = require dirname(__DIR__)
    . '/bootstrap/app.php';

$application->boot();

/*
|--------------------------------------------------------------------------
| Resolve HTTP services
|--------------------------------------------------------------------------
*/

$container = $application->container();

$requests = $container->make(
    RequestFactoryInterface::class
);

$responses = $container->make(
    ResponseFactory::class
);

$emitter = $container->make(
    ResponseEmitterInterface::class
);

/*
|--------------------------------------------------------------------------
| Capture incoming request
|--------------------------------------------------------------------------
*/

$request = $requests->capture();

/*
|--------------------------------------------------------------------------
| Generate temporary application response
|--------------------------------------------------------------------------
*/

$name = $application->config()->get(
    'app.name',
    'Careminate'
);

if (!is_string($name)) {
    $name = 'Careminate';
}

$response = $responses->text(
    sprintf(
        '%s Framework is running.',
        $name
    )
);

/*
|--------------------------------------------------------------------------
| Emit HTTP response
|--------------------------------------------------------------------------
*/

$emitter->emit(
    $response,
    $request->getMethod() === 'HEAD'
);
