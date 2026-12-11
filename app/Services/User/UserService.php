<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Repositories\ProfileRepository;
use App\Repositories\UserRepository;
use Careminate\Database\Contract\ConnectionInterface;
use RuntimeException;

final class UserService
{
    private readonly UserRepository $users;

    private readonly ProfileRepository $profiles;

    public function __construct(
        private readonly ConnectionInterface $database
    ) {
        $this->users = new UserRepository($database);

        $this->profiles = new ProfileRepository($database);
    }

    /**
     * @return array{
     *     user_id: string,
     *     profile_id: string
     * }
     */
    public function createWithProfile(
        string $name,
        string $email,
        string $displayName,
        ?string $biography = null
    ): array {
        return $this->database->transaction(
            function (
                ConnectionInterface $database
            ) use (
                $name,
                $email,
                $displayName,
                $biography
            ): array {
                $userId = $this->users->create(
                    $name,
                    $email
                );

                $identifier = filter_var(
                    $userId,
                    FILTER_VALIDATE_INT
                );

                if (
                    $identifier === false
                    || $identifier < 1
                ) {
                    throw new RuntimeException(
                        'Invalid generated user identifier.'
                    );
                }

                $profileId = $this->profiles->create(
                    $identifier,
                    $displayName,
                    $biography
                );

                return [
                    'user_id' => $userId,
                    'profile_id' => $profileId,
                ];
            }
        );
    }

    /**
     * @return array{
     *     user: array<string, mixed>,
     *     profile: array<string, mixed>|null
     * }|null
     */
    public function findWithProfile(
        int $userId
    ): ?array {
        $user = $this->users->find($userId);

        if ($user === null) {
            return null;
        }

        return [
            'user' => $user,
            'profile' => $this->profiles->findByUser(
                $userId
            ),
        ];
    }

    public function delete(int $userId): bool
    {
        return $this->database->transaction(
            function (
                ConnectionInterface $database
            ) use ($userId): bool {
                return $this->users->delete($userId) === 1;
            }
        );
    }
}
