<?php

declare(strict_types=1);

namespace App\Providers;

use Careminate\Foundation\ServiceProvider;
use Careminate\Queue\Contract\QueueInterface;
use Careminate\Scheduling\Frequency;
use Careminate\Scheduling\Schedule;
use Careminate\Scheduling\ScheduledTask;
use Psr\Log\LoggerInterface;

final class ApplicationSchedulingServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $container = $this->container();

        $container->make(Schedule::class)->add(new ScheduledTask('app.heartbeat', Frequency::everyMinute(), static function () use ($container): void {
            $container->make(LoggerInterface::class)->info('Scheduler heartbeat.');
        }));

        $schedule = $container->make(
            Schedule::class
        );

        $schedule->add(
            new ScheduledTask(
                'reports.daily',

                Frequency::dailyAt(
                    8,
                    0,
                    'Asia/Dubai'
                ),

                static function () use (
                    $container
                ): void {
                    $container
                        ->make(QueueInterface::class)
                        ->dispatch(
                            'reports.log',

                            [
                                'report_id' => 'daily-report',
                            ]
                        );
                }
            )
        );
    }
}
