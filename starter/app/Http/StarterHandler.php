<?php

declare(strict_types=1);

namespace App\Http;

use Careminate\Health\Http\HealthController;
use Careminate\Http\ResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class StarterHandler implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactory $responses,
        private HealthController $health,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        if (!in_array($path, ['/', '/health/live', '/health/ready'], true)) {
            return $this->responses->json(['message' => 'Not found.'], 404)
                ->withHeader('Cache-Control', 'no-store');
        }
        if (!in_array($request->getMethod(), ['GET', 'HEAD'], true)) {
            return $this->responses->json(['message' => 'Method not allowed.'], 405)
                ->withHeader('Allow', 'GET, HEAD')
                ->withHeader('Cache-Control', 'no-store');
        }

        return match ($path) {
            '/health/live' => $this->health->live(),
            '/health/ready' => $this->health->ready(),
            default => $this->responses->json(['application' => 'Careminate Starter'])
                ->withHeader('Cache-Control', 'no-store'),
        };
    }
}
