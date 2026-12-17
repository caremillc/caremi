<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Http\ResponseFactory;
use Careminate\View\Contract\ViewFactoryInterface;
use Psr\Http\Message\ResponseInterface;

final readonly class WelcomeController
{
    public function __construct(
        private ViewFactoryInterface $views,
        private ResponseFactory $responses,
        private RepositoryInterface $config
    ) {
    }

    public function index(): ResponseInterface
    {
        $name = $this->config->get(
            'app.name',
            'Careminate'
        );

        $html = $this->views->render(
            'welcome',
            [
                'name' => is_string($name)
                    ? $name
                    : 'Careminate',
            ]
        );

        return $this->responses->html($html);
    }
}
