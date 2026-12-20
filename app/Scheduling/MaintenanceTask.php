<?php

declare(strict_types=1);

namespace App\Scheduling;

use Careminate\Scheduling\Contract\ScheduledTaskInterface;
use Psr\Log\LoggerInterface;

final readonly class MaintenanceTask
    implements ScheduledTaskInterface
{
    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    public function run(): void
    {
        $this->logger->info(
            'Scheduled maintenance executed.'
        );
    }
}