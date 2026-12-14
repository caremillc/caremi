<?php

declare(strict_types=1);

use Careminate\Environment\Contract\RepositoryInterface;

return static function (RepositoryInterface $environment): array {
    return [
        'default' => $environment->get('CACHE_STORE', 'file'),
        'stores' => [
            'file' => ['driver' => 'file'],
            'array' => ['driver' => 'array'],
            'null' => ['driver' => 'null'],
        ],
    ];
};
