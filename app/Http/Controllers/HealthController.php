<?php

declare(strict_types=1);

namespace App\Http\Controllers;

final class HealthController
{
    /**
     * @return array<string, string>
     */
    public function __invoke(): array
    {
        return [
            'status' => 'ok',
            'framework' => 'Careminate',
        ];
    }
}
