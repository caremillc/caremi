<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;

return static function (
    RepositoryInterface $environment
): array {
    return [
        'name' => $environment->get(
            'APP_NAME',
            'Careminate'
        ),

        'environment' => $environment->get(
            'APP_ENV',
            'production'
        ),

        'debug' => $environment->boolean(
            'APP_DEBUG',
            false
        ),

        'timezone' => $environment->get(
            'APP_TIMEZONE',
            'UTC'
        ),

        'url' => $environment->get(
            'APP_URL',
            'http://localhost:8000'
        ),

        'port' => $environment->integer(
            'APP_PORT',
            8000
        ),
    ];
};
