<?php

declare(strict_types=1);

namespace App\Repositories;

use Careminate\Database\Contract\ConnectionInterface;

final class UserRepository
{
    public function __construct(
        private readonly ConnectionInterface $database
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return $this->database
            ->table('users')
            ->select([
                'id',
                'name',
                'email',
            ])
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        return $this->database
            ->table('users')
            ->select([
                'id',
                'name',
                'email',
            ])
            ->where('id', '=', $id)
            ->first();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(
        string $email
    ): ?array {
        return $this->database
            ->table('users')
            ->select([
                'id',
                'name',
                'email',
            ])
            ->where('email', '=', $email)
            ->first();
    }

    public function create(
        string $name,
        string $email
    ): string {
        return $this->database
            ->table('users')
            ->insertGetId([
                'name' => $name,
                'email' => $email,
            ]);
    }

    public function update(
        int $id,
        string $name,
        string $email
    ): int {
        return $this->database
            ->table('users')
            ->where('id', '=', $id)
            ->update([
                'name' => $name,
                'email' => $email,
                'updated_at' => gmdate(
                    'Y-m-d H:i:s'
                ),
            ]);
    }

    public function delete(int $id): int
    {
        return $this->database
            ->table('users')
            ->where('id', '=', $id)
            ->delete();
    }

    public function exists(int $id): bool
    {
        return $this->database
            ->table('users')
            ->where('id', '=', $id)
            ->exists();
    }

    public function count(): int
    {
        return $this->database
            ->table('users')
            ->count();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function paginate(
        int $limit,
        int $offset = 0
    ): array {
        return $this->database
            ->table('users')
            ->select([
                'id',
                'name',
                'email',
            ])
            ->orderBy('id')
            ->limit($limit)
            ->offset($offset)
            ->get();
    }
}
