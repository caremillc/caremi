<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Profile;
use App\Models\User;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\ORM\Collection\ModelCollection;
use Careminate\Database\ORM\Exception\ModelException;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\ORM\Pagination\PaginationMetadata;
use Careminate\Database\ORM\Pagination\Paginator;

final class OrmUserService
{
    public function __construct(private readonly ModelManager $models, private readonly ConnectionManagerInterface $database)
    {
    }

    /** @return array{user: User, profile: Profile} */
    public function createWithProfile(string $name, string $email, string $displayName, ?string $biography = null, ?string $connection = null): array
    {
        $database = $this->database->connection($connection);
        return $database->transaction(function (ConnectionInterface $database) use ($name, $email, $displayName, $biography): array {
            $user = $this->models->create(User::class, ['name' => $name, 'email' => $email], $database->name());
            $id = $user->key();
            if (!is_int($id) || $id <= 0) {
                throw new ModelException('Invalid user identifier.');
            }
            $profile = $this->models->create(Profile::class, ['user_id' => $id, 'display_name' => $displayName, 'biography' => $biography], $database->name());
            return ['user' => $user, 'profile' => $profile];
        });
    }

    /** @return array{user: User, profile: Profile|null}|null */
    public function findWithProfile(int $userId, ?string $connection = null): ?array
    {
        $user = $this->models->query(User::class, $connection)->with('profile')->find($userId);
        if ($user === null) {
            return null;
        }
        $profile = $user->getRelation('profile');
        if ($profile !== null && !$profile instanceof Profile) {
            throw new ModelException('Unexpected profile relationship type.');
        }
        return ['user' => $user, 'profile' => $profile];
    }

    public function findWithRelationships(int $userId, ?string $connection = null): ?User
    {
        return $this->models->query(User::class, $connection)->with(['profile', 'roles'])->find($userId);
    }

    public function updateName(int $userId, string $name, ?string $connection = null): User
    {
        $user = $this->models->query(User::class, $connection)->findOrFail($userId);
        $user->setAttribute('name', $name);
        $this->models->save($user);
        return $user;
    }

    public function delete(int $userId, ?string $connection = null): void
    {
        $this->models->delete($this->models->query(User::class, $connection)->findOrFail($userId));
    }

    /** @return ModelCollection<User> */
    public function all(?string $connection = null): ModelCollection
    {
        return $this->models->query(User::class, $connection)->with('profile')->orderBy('id')->collection();
    }

    /** @return Paginator<User> */
    public function paginate(int $perPage = PaginationMetadata::DEFAULT_PER_PAGE, int $page = 1, ?string $connection = null): Paginator
    {
        return $this->models->query(User::class, $connection)->with(['profile', 'roles'])->orderBy('id')->paginate($perPage, $page);
    }

    /** @return Paginator<User> */
    public function searchByName(string $name, int $perPage = PaginationMetadata::DEFAULT_PER_PAGE, int $page = 1, ?string $connection = null): Paginator
    {
        $name = trim($name);
        if ($name === '') {
            throw new ModelException('Search name cannot be empty.');
        }
        return $this->models->query(User::class, $connection)->where('name', '=', $name)->with('profile')->orderBy('id')->paginate($perPage, $page);
    }
}
