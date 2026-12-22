<?php

declare(strict_types=1);

namespace App\Providers;

use Careminate\Authorization\PolicyRegistry;
use Careminate\Authorization\Contract\GateInterface;
use Careminate\Filesystem\Upload\OwnedUpload;
use Careminate\Filesystem\Upload\OwnedUploadPolicy;
use Careminate\Filesystem\Upload\PrivateUploadDownload;
use Careminate\Filesystem\Upload\PrivateUploadStorage;
use Careminate\Filesystem\Upload\UploadPolicy;
use Careminate\Foundation\ServiceProvider;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Container\ContainerInterface;

final class PrivateUploadServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $container = $this->container();
        $config = $this->application()->config();
        $basePath = $this->application()->basePath();
        $container->singleton(PrivateUploadStorage::class, static function (ContainerInterface $c) use ($config, $basePath): PrivateUploadStorage {
            $root = $config->get('uploads.root');
            $limit = $config->get('uploads.max_bytes', 2097152);
            if (!is_string($root) || $root === '' || !is_int($limit)) {
                throw new \LogicException('Invalid private upload configuration.');
            }
            $canonical = realpath($root);
            $public = realpath($basePath.'/public');
            if ($canonical === false || $public === false) {
                throw new \LogicException('Private or public storage directory is unavailable.');
            }
            $privatePath = rtrim(str_replace('\\', '/', $canonical), '/');
            $publicPath = rtrim(str_replace('\\', '/', $public), '/');
            if (PHP_OS_FAMILY === 'Windows') {
                $privatePath = strtolower($privatePath);
                $publicPath = strtolower($publicPath);
            }
            if ($privatePath === $publicPath
                || str_starts_with($privatePath.'/', $publicPath.'/')
                || str_starts_with($publicPath.'/', $privatePath.'/')) {
                throw new \LogicException('Private uploads must be separate from the public directory.');
            }
            return new PrivateUploadStorage($root, new UploadPolicy($limit));
        });
        $container->singleton(PrivateUploadDownload::class, static function (ContainerInterface $c): PrivateUploadDownload {
            $storage = $c->get(PrivateUploadStorage::class);
            $gate = $c->get(GateInterface::class);
            if (!$storage instanceof PrivateUploadStorage || !$gate instanceof GateInterface) {
                throw new \LogicException('Invalid private upload services.');
            }
            $factory = new Psr17Factory();
            return new PrivateUploadDownload($storage, $gate, $factory, $factory);
        });
    }

    public function boot(): void
    {
        $this->container()->make(PolicyRegistry::class)->register(OwnedUpload::class, new OwnedUploadPolicy());
    }
}
