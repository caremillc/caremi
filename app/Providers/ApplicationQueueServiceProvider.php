<?php

declare(strict_types=1);

namespace App\Providers;
use App\Jobs\LogReportJob;
use Careminate\Foundation\ServiceProvider;
use Careminate\Queue\JobRegistry;
final class ApplicationQueueServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void { $this->container()->make(JobRegistry::class)->register('reports.log', LogReportJob::class); }
}
