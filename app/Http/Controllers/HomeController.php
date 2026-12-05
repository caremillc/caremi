<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Careminate\Config\Contract\RepositoryInterface;

final class HomeController
{
    public function __construct(
        private readonly RepositoryInterface $config
    ) {
    }

    public function __invoke(): string
    {
        $name = $this->config->get(
            'app.name',
            'Careminate'
        );

        if (!is_string($name)) {
            $name = 'Careminate';
        }

        return sprintf(
            '%s Framework is running.',
            $name
        );
    }
}
