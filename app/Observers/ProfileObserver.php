<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Profile;
use Careminate\Database\ORM\Event\Exception\ModelEventException;
use Careminate\Database\ORM\Event\ModelEvent;
use Careminate\Database\ORM\Event\ModelObserver;

final class ProfileObserver extends ModelObserver
{
    public function saving(ModelEvent $event): void
    {
        $profile = $event->model;

        if (!$profile instanceof Profile) {
            throw new ModelEventException(
                'Invalid model supplied to ProfileObserver.'
            );
        }

        $displayName = $profile->getAttribute(
            'display_name'
        );

        if (
            !is_string($displayName)
            || trim($displayName) === ''
        ) {
            $event->cancel();

            return;
        }

        $profile->setAttribute(
            'display_name',
            trim($displayName)
        );

        foreach (['city', 'country'] as $attribute) {
            if (!$profile->hasAttribute($attribute)) {
                continue;
            }

            $value = $profile->getAttribute(
                $attribute
            );

            if (is_string($value)) {
                $value = trim($value);

                $profile->setAttribute(
                    $attribute,
                    $value === '' ? null : $value
                );
            }
        }
    }
}
