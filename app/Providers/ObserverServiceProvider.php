<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Profile;
use App\Models\User;
use App\Observers\ProfileObserver;
use App\Observers\UserObserver;
use Careminate\Database\ORM\Event\ModelObserverRegistry;
use Careminate\Foundation\ServiceProvider;

final class ObserverServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $observers = $this->container()->make(
            ModelObserverRegistry::class
        );

        $observers->observe(
            User::class,
            UserObserver::class
        );

        $observers->observe(
            Profile::class,
            ProfileObserver::class
        );

        $scopes = $this->container()->make(
            \Careminate\Database\ORM\Scope\ScopeRegistry::class
        );

        $scopes->register(
            \App\Models\Document::class,
            'hasContent',
            new \App\Scopes\DocumentContentScope()
        );
    }
}
