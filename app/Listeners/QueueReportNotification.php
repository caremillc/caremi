<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReportGenerated;
use Careminate\Queue\Contract\QueueInterface;

final readonly class QueueReportNotification
{
    public function __construct(
        private QueueInterface $queue
    ) {
    }

    public function __invoke(
        ReportGenerated $event
    ): void {
        $this->queue->dispatch(
            'reports.log',
            [
                'report_id' => $event->reportId,
            ]
        );
    }
}
