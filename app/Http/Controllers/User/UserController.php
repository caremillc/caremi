<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use Careminate\Http\ResponseFactory;
use Careminate\Routing\Contract\UrlGeneratorInterface;
use Psr\Http\Message\ResponseInterface;

final class UserController
{
    public function __construct(
        private readonly ResponseFactory $responses
    ) {
    }

    public function show(int $id): ResponseInterface
    {
        return $this->responses->json([
            'id' => $id,
        ]);
    }

    public function store(): ResponseInterface
    {
        return $this->responses->json([
            'message' => 'Example creation response.',
        ], 201);
    }

    public function update(
        int $id
    ): ResponseInterface {
        return $this->responses->json([
            'id' => $id,
            'message' => 'Example update response.',
        ]);
    }

    public function patch(
        int $id
    ): ResponseInterface {
        return $this->responses->json([
            'id' => $id,
            'message' => 'Example partial update response.',
        ]);
    }

    public function destroy(
        int $id
    ): ResponseInterface {
        return $this->responses->noContent();
    }

    public function links(
        int $id,
        UrlGeneratorInterface $urls
    ): ResponseInterface {
        return $this->responses->json([
            'id' => $id,
            'links' => [
                'self' => $urls->route(
                    'api.v1.users.show',
                    ['id' => $id]
                ),
                'create' => $urls->route(
                    'api.v1.users.store'
                ),
            ],
        ]);
    }
}
