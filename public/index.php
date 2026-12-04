<?php

declare(strict_types=1);

use Careminate\Foundation\Application;
use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\Middleware\CallableRequestHandler;
use Careminate\Http\Middleware\Contract\PipelineInterface;
use Careminate\Http\ResponseFactory;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Exception\MethodNotAllowedException;
use Careminate\Routing\Exception\RouteNotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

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

$router = $container->make(
    RouterInterface::class
);

$pipeline = $container->make(
    PipelineInterface::class
);

/*
|--------------------------------------------------------------------------
| Capture incoming request
|--------------------------------------------------------------------------
*/

$request = $requests->capture();

/*
|--------------------------------------------------------------------------
| Create terminal request handler
|--------------------------------------------------------------------------
*/

$terminal = new CallableRequestHandler(
    static function (
        ServerRequestInterface $request
    ) use ($router, $responses): ResponseInterface {
        try {
            $match = $router->match($request);
        } catch (RouteNotFoundException $exception) {
            return $responses->text(
                '404 Not Found',
                404
            );
        } catch (MethodNotAllowedException $exception) {
            return $responses->text(
                '405 Method Not Allowed',
                405
            )->withHeader(
                'Allow',
                implode(
                    ', ',
                    $exception->allowedMethods()
                )
            );
        }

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

        return $response;
    }
);

/*
|--------------------------------------------------------------------------
| Execute middleware pipeline
|--------------------------------------------------------------------------
*/

try {
    $response = $pipeline->process(
        $request,
        $terminal
    );
} catch (Throwable $exception) {
    error_log(
        'Careminate request processing failed: '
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
