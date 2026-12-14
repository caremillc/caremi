<?php

declare(strict_types=1);

namespace App\Authentication;

use App\Models\Account;
use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authentication\Identity;
use Careminate\Database\ORM\ModelManager;
use Careminate\Session\Contract\IdentityResolverInterface;

final readonly class AccountIdentityResolver implements IdentityResolverInterface
{
    public function __construct(
        private ModelManager $models
    ) {
    }

    public function resolve(
        int|string $id
    ): ?AuthenticatableInterface {
        $account = $this->models
            ->query(Account::class)
            ->find($id);

        if (
            $account === null
            || $account->getAttribute('active') !== true
            || $account->key() !== $id
        ) {
            return null;
        }

        return new Identity($id);
    }
}