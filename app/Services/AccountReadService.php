<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\Security\PublicModelProjection;
use Careminate\Database\Security\QueryFieldMap;
use Careminate\Database\Security\ScopedModelReader;

/** Optional integration: return only the authenticated account's public fields. */
final readonly class AccountReadService
{
    public function __construct(private ModelManager $models)
    {
    }

    /** @return array<string, string|int|float|bool|null>|null */
    public function findForIdentity(AuthenticatableInterface $identity, int|string $requestedId): ?array
    {
        $reader = new ScopedModelReader($this->models, Account::class, 'id', new QueryFieldMap([], ['id' => 'id']));
        $account = $reader->find($identity, $requestedId);
        return $account === null ? null : new PublicModelProjection(['id', 'email'])->project($account);
    }
}
