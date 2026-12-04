<?php

declare(strict_types=1);

use Careminate\Foundation\Application;
use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\ResponseFactory;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Exception\MethodNotAllowedException;
use Careminate\Routing\Exception\RouteNotFoundException;
use Psr\Http\Message\ResponseInterface;

/*
|--------------------------------------------------------------------------
| Register Composer autoloader
|--------------------------------------------------------------------------
*/

require dirname(__DIR__) . '/vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Bootstrap application
|--------------------------------------------------------------------------
*/

/** @var Application $application */
$application = require dirname(__DIR__)
    . '/bootstrap/app.php';

$application->boot();

/*
|--------------------------------------------------------------------------
| Resolve HTTP and routing services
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

$router = $container->make(
    RouterInterface::class
);

/*
|--------------------------------------------------------------------------
| Capture HTTP request
|--------------------------------------------------------------------------
*/

$request = $requests->capture();

/*
|--------------------------------------------------------------------------
| Match and temporarily dispatch route
|--------------------------------------------------------------------------
*/

try {
    $match = $router->match($request);

    $handler = $match->route()->handler();

    if (!$handler instanceof Closure) {
        throw new LogicException(
            'Controller dispatch is not implemented.'
        );
    }

    $response = $handler(
        $request,
        $match->parameters()
    );

    if (!$response instanceof ResponseInterface) {
        throw new LogicException(
            'Route handlers must return a PSR-7 response.'
        );
    }
} catch (RouteNotFoundException $exception) {
    $response = $responses->text(
        '404 Not Found',
        404
    );
} catch (MethodNotAllowedException $exception) {
    $response = $responses->text(
        '405 Method Not Allowed',
        405
    )->withHeader(
        'Allow',
        implode(', ', $exception->allowedMethods())
    );
} catch (Throwable $exception) {
    error_log(
        'Careminate route execution failed: '
        . $exception::class
    );

    $response = $responses->text(
        '500 Internal Server Error',
        500
    );
}

/*
|--------------------------------------------------------------------------
| Emit HTTP response
|--------------------------------------------------------------------------
*/

$emitter->emit(
    $response,
    $request->getMethod() === 'HEAD'
);
