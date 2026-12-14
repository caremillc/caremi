<?php

declare(strict_types=1);

namespace App\Providers;
use App\Models\Account;
use App\Policies\AccountPolicy;
use Careminate\Authorization\PolicyRegistry;
use Careminate\Foundation\ServiceProvider;
final class AccountAuthorizationServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void
    { $this->container()->make(PolicyRegistry::class)->register(Account::class, new AccountPolicy()); }
}
