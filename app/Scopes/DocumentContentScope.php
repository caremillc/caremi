<?php

declare(strict_types=1);

namespace App\Scopes;

use Careminate\Database\ORM\ModelMetadata;
use Careminate\Database\ORM\Scope\Contract\ScopeInterface;
use Careminate\Database\Query\Contract\BuilderInterface;

final class DocumentContentScope implements ScopeInterface
{
    public function apply(
        BuilderInterface $query,
        ModelMetadata $metadata
    ): void {
        $query->whereNotNull('content');
    }
}
