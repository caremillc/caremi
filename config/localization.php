<?php
declare(strict_types=1);
use Careminate\Environment\Contract\RepositoryInterface;
return static fn (RepositoryInterface $environment): array => [
    'default' => $environment->get('APP_LOCALE', 'en'),
    'fallback' => $environment->get('APP_FALLBACK_LOCALE', 'en'),
    'supported' => ['en','ar'],
];