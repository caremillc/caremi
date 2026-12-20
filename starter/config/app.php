<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;

return static function (RepositoryInterface $environment): array {
    return [
        'name' => 'Careminate Starter',
        'environment' => $environment->get('APP_ENV', 'local'),
        'debug' => match ($environment->get('APP_DEBUG', 'false')) {
            'true', '1' => true,
            'false', '0' => false,
            default => throw new InvalidArgumentException('Invalid APP_DEBUG.'),
        },
    ];
};
