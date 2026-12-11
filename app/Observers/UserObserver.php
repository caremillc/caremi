<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\User;
use Careminate\Database\ORM\Event\Exception\ModelEventException;
use Careminate\Database\ORM\Event\ModelEvent;
use Careminate\Database\ORM\Event\ModelObserver;

final class UserObserver extends ModelObserver
{
    public function saving(ModelEvent $event): void
    {
        $user = $event->model;

        if (!$user instanceof User) {
            throw new ModelEventException(
                'Invalid model supplied to UserObserver.'
            );
        }

        $name = $user->getAttribute('name');

        $email = $user->getAttribute('email');

        if (!is_string($name) || trim($name) === '') {
            $event->cancel();

            return;
        }

        if (!is_string($email)) {
            $event->cancel();

            return;
        }

        $email = strtolower(trim($email));

        if (
            filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            ) === false
        ) {
            $event->cancel();

            return;
        }

        $user->setAttribute(
            'name',
            trim($name)
        );

        $user->setAttribute(
            'email',
            $email
        );
    }
}
