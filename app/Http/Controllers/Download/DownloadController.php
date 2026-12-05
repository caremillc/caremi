<?php

declare(strict_types=1);

namespace App\Http\Controllers\Download;

use Careminate\Foundation\Application;
use Careminate\Http\BinaryFileResponseFactory;
use Psr\Http\Message\ResponseInterface;

final class DownloadController
{
    public function __construct(
        private readonly Application $application,
        private readonly BinaryFileResponseFactory $files
    ) {
    }

    public function download(): ResponseInterface
    {
        return $this->files->download(
            $this->path(),
            'careminate-example.txt',
            'text/plain'
        );
    }

    public function preview(): ResponseInterface
    {
        return $this->files->inline(
            $this->path(),
            'text/plain',
            'careminate-example.txt'
        );
    }

    private function path(): string
    {
        return $this->application->basePath()
            . '/storage/app/example.txt';
    }
}
