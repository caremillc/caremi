<?php

declare(strict_types=1);
namespace App\Providers;
use App\Events\ReportGenerated;
use App\Listeners\LogReportGenerated;
use Careminate\Event\Contract\ListenerRegistryInterface;
use Careminate\Foundation\ServiceProvider;
final class ApplicationEventServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void
    {
        $this->container()->make(ListenerRegistryInterface::class)->listen(ReportGenerated::class, LogReportGenerated::class);
    }
}
