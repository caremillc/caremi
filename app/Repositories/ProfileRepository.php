<?php

declare(strict_types=1);

namespace App\Repositories;

use Careminate\Database\Contract\ConnectionInterface;

final class ProfileRepository
{
    public function __construct(
        private readonly ConnectionInterface $database
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        return $this->database
            ->table('profiles')
            ->where('id', '=', $id)
            ->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUser(
        int $userId
    ): ?array {
        return $this->database
            ->table('profiles')
            ->where('user_id', '=', $userId)
            ->first();
    }

    public function create(
        int $userId,
        string $displayName,
        ?string $biography = null
    ): string {
        return $this->database
            ->table('profiles')
            ->insertGetId([
                'user_id' => $userId,
                'display_name' => $displayName,
                'biography' => $biography,
            ]);
    }

    public function update(
        int $id,
        string $displayName,
        ?string $biography
    ): int {
        return $this->database
            ->table('profiles')
            ->where('id', '=', $id)
            ->update([
                'display_name' => $displayName,
                'biography' => $biography,
                'updated_at' => gmdate(
                    'Y-m-d H:i:s'
                ),
            ]);
    }

    public function delete(int $id): int
    {
        return $this->database
            ->table('profiles')
            ->where('id', '=', $id)
            ->delete();
    }

    public function existsForUser(
        int $userId
    ): bool {
        return $this->database
            ->table('profiles')
            ->where('user_id', '=', $userId)
            ->exists();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function active(): array
    {
        return $this->database
            ->table('profiles')
            ->where('active', '=', true)
            ->orderBy('id')
            ->get();
    }
}
