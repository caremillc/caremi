<?php

declare(strict_types=1);

namespace App\Providers;

use App\Jobs\LogReportJob;
use Careminate\Foundation\ServiceProvider;
use Careminate\Mail\Queue\SendMailJob;
use Careminate\Notification\Queue\SendNotificationJob;
use Careminate\Queue\JobRegistry;

final class ApplicationQueueServiceProvider
    extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $registry = $this->container()
            ->make(JobRegistry::class);

        $registry->register(
            'reports.log',
            LogReportJob::class
        );

        $registry->register(
            'mail.send',
            SendMailJob::class
        );

        $registry->register(
            'notification.send',
            SendNotificationJob::class
        );
    }
}
