<?php

declare(strict_types=1);

namespace App\Policies;
use App\Models\Account;
use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authorization\Contract\PolicyInterface;
final class AccountPolicy implements PolicyInterface
{
    public function allows(AuthenticatableInterface $identity, string $ability, object $resource): bool
    {
        return $resource instanceof Account && $resource->exists() && $ability === 'accounts.view' && $resource->key() === $identity->identifier();
    }
}
