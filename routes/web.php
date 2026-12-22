<?php

declare(strict_types=1);

use App\Http\Controllers\Download\DownloadController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\User\UserController;
use App\Http\Controllers\WelcomeController;
use App\Http\Middleware\ApiMiddleware;
use Careminate\Health\Http\HealthController as InfrastructureHealthController;
use Careminate\Http\Middleware\RequestSizeMiddleware;
use Careminate\Http\ResponseFactory;
use Careminate\RateLimiting\Http\ThrottleMiddleware;
use Careminate\Routing\Contract\RouterInterface;
use Psr\Http\Message\ResponseInterface;

return static function (
    RouterInterface $router,
    ResponseFactory $responses
): void {
    /*
    |--------------------------------------------------------------------------
    | Web routes
    |--------------------------------------------------------------------------
    */
    $router->get('/welcome',[WelcomeController::class, 'index'],'welcome');

    $router->get('/',HomeController::class,'home');

    $router->get(
        '/health',
        HealthController::class,
        'health'
    );

    $router->get(
        '/hello/{name}',
        static fn(string $name): string =>
        'Hello, ' . $name,
        'hello'
    );

    $router->get(
        '/users/{id}',
        [UserController::class, 'show'],
        'users.show',
        ['id' => '[0-9]+']
    );

    $router->post(
        '/users',
        [UserController::class, 'store'],
        'users.store',
        middleware: [RequestSizeMiddleware::class]
    );

    /*
    |--------------------------------------------------------------------------
    | File routes
    |--------------------------------------------------------------------------
    */

    $router->group(
        [
            'prefix' => '/files/example',
            'name' => 'files.example.',
        ],
        static function (
            RouterInterface $router
        ): void {
            $router->get(
                '/download',
                [DownloadController::class, 'download'],
                'download'
            );

            $router->get(
                '/preview',
                [DownloadController::class, 'preview'],
                'preview'
            );
        }
    );

    /*
    |--------------------------------------------------------------------------
    | API routes
    |--------------------------------------------------------------------------
    */

    $router->group(
        [
            'prefix' => '/api',
            'name' => 'api.',
        ],
        static function (
            RouterInterface $router
        ) use ($responses): void {
            $router->group(
                [
                    'prefix' => '/v1',
                    'name' => 'v1.',
                    'constraints' => [
                        'id' => '[0-9]+',
                    ],
                    'middleware' => [
                        ApiMiddleware::class,
                        RequestSizeMiddleware::class,
                        ThrottleMiddleware::class,
                    ],
                ],
                static function (
                    RouterInterface $router
                ) use ($responses): void {
                    $router->get(
                        '/users/{id}',
                        [UserController::class, 'show'],
                        'users.show'
                    );

                    $router->post(
                        '/users',
                        [UserController::class, 'store'],
                        'users.store'
                    );

                    $router->put(
                        '/users/{id}',
                        [UserController::class, 'update'],
                        'users.update'
                    );

                    $router->patch(
                        '/users/{id}',
                        [UserController::class, 'patch'],
                        'users.patch'
                    );

                    $router->delete(
                        '/users/{id}',
                        [UserController::class, 'destroy'],
                        'users.destroy'
                    );

                    $router->get(
                        '/users/{id}/links',
                        [UserController::class, 'links'],
                        'users.links'
                    );

                    $router->options(
                        '/users/{id}',
                        static fn(): ResponseInterface =>
                        $responses->noContent()
                            ->withHeader(
                                'Allow',
                                'GET, HEAD, PUT, PATCH, DELETE, OPTIONS'
                            ),
                        'users.options'
                    );
                }
            );
        }
    );

    $router->get(
        '/health/live',
        [InfrastructureHealthController::class, 'live'],
        'health.live'
    );

    $router->get(
        '/health/ready',
        [InfrastructureHealthController::class, 'ready'],
        'health.ready'
    );
};
