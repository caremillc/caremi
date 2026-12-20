<?php

declare(strict_types=1);

namespace App\Health\Http;

use Careminate\Health\Contract\HealthManagerInterface;
use Careminate\Health\HealthStatus;
use Careminate\Http\ResponseFactory;
use Psr\Http\Message\ResponseInterface;

final readonly class HealthController
{
    public function __construct(
        private HealthManagerInterface $health,
        private ResponseFactory $responses
    ) {
    }

    public function live(): ResponseInterface
    {
        return $this->responses
            ->json(['status' => 'alive'])
            ->withHeader(
                'Cache-Control',
                'no-store'
            );
    }

    public function ready(): ResponseInterface
    {
        $status = $this->health
            ->report()
            ->status();

        return $this->responses
            ->json(
                ['status' => $status->value],

                $status === HealthStatus::Unhealthy
                    ? 503
                    : 200
            )
            ->withHeader(
                'Cache-Control',
                'no-store'
            );
    }
}
