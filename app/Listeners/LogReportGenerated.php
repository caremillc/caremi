<?php

declare(strict_types=1);
namespace App\Listeners;
use App\Events\ReportGenerated;
use Psr\Log\LoggerInterface;
final readonly class LogReportGenerated
{
    public function __construct(private LoggerInterface $logger) {}
    public function __invoke(ReportGenerated $event): void
    {
        $this->logger->info('Report generated.', ['report_id' => $event->reportId]);
    }
}
