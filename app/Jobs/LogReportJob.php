<?php

declare(strict_types=1);

namespace App\Jobs;
use Careminate\Queue\Contract\JobInterface;
use Psr\Log\LoggerInterface;
final readonly class LogReportJob implements JobInterface
{
    public function __construct(private LoggerInterface $logger) {}
    /** @param array<string, mixed> $payload */
    public function handle(array $payload): void
    {
        $id = $payload['report_id'] ?? null;
        if (!is_string($id) || preg_match('/\A[a-zA-Z0-9_-]{1,64}\z/', $id) !== 1) { throw new \InvalidArgumentException('Invalid report ID.'); }
        $this->logger->info('Queued report notification.', ['report_id' => $id]);
    }
}
