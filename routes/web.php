<?php

declare(strict_types=1);

use Careminate\Http\ResponseFactory;
use Careminate\Routing\Contract\RouterInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

return static function (
    RouterInterface $router,
    ResponseFactory $responses
): void {
    $router->get(
        '/',
        static fn (): ResponseInterface =>
            $responses->text(
                'Careminate Framework is running.'
            ),
        'home'
    );

    $router->get(
        '/health',
        static fn (): ResponseInterface =>
            $responses->json([
                'status' => 'ok',
                'framework' => 'Careminate',
            ]),
        'health'
    );

    $router->get(
        '/hello/{name}',
        /**
         * @param array<string, string> $parameters
         */
        static function (
            ServerRequestInterface $request,
            array $parameters
        ) use ($responses): ResponseInterface {
            return $responses->text(
                'Hello, '
                . ($parameters['name'] ?? 'Guest')
            );
        },
        'hello'
    );

    $router->get(
        '/users/{id}',
        /**
         * @param array<string, string> $parameters
         */
        static function (
            ServerRequestInterface $request,
            array $parameters
        ) use ($responses): ResponseInterface {
            return $responses->json([
                'id' => $parameters['id'] ?? null,
            ]);
        },
        'users.show',
        ['id' => '[0-9]+']
    );

    $router->post(
        '/users',
        static fn (): ResponseInterface =>
            $responses->json([
                'message' => 'Example creation response.',
            ], 201),
        'users.store'
    );
};
