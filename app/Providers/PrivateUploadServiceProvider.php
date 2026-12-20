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
        $container->singleton(PrivateUploadStorage::class, static function (ContainerInterface $c) use ($config): PrivateUploadStorage {
            $root = $config->get('uploads.root');
            $limit = $config->get('uploads.max_bytes', 2097152);
            if (!is_string($root) || $root === '' || !is_int($limit)) {
                throw new \LogicException('Invalid private upload configuration.');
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
