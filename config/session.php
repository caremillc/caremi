<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;

return static function (
    RepositoryInterface $environment
): array {
    return [
        'name' => $environment->get('SESSION_NAME','CAREMISESSID'),

        'secure' => $environment->boolean('SESSION_SECURE',true),

        'idle_seconds' => $environment->integer('SESSION_IDLE_SECONDS',1800),

        'absolute_seconds' => $environment->integer('SESSION_ABSOLUTE_SECONDS',28800),
    ];
};
