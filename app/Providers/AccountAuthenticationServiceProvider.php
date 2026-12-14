<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Account;
use Careminate\Authentication\AuthenticationManager;
use Careminate\Authentication\Contract\PasswordHasherInterface;
use Careminate\Authentication\CredentialGuard;
use Careminate\Authentication\OrmUserProvider;
use Careminate\Database\ORM\ModelManager;
use Careminate\Foundation\ServiceProvider;

final class AccountAuthenticationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $container = $this->container();

        $provider = new OrmUserProvider(
            $container->make(ModelManager::class),
            Account::class
        );

        $guard = new CredentialGuard(
            $provider,
            $container->make(
                PasswordHasherInterface::class
            )
        );

        $container->make(
            AuthenticationManager::class
        )->register('default', $guard);
    }
}
