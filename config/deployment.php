<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;

return static function (RepositoryInterface $environment): array {
    return [
        'public_url' => $environment->get('APP_URL', ''),
    ];
};
