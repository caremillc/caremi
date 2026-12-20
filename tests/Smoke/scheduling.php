<?php

declare(strict_types=1);
require dirname(__DIR__, 2) . '/vendor/autoload.php';
use Careminate\Scheduling\{Frequency, Schedule, ScheduledTask, Scheduler, TaskStatus};
use Careminate\Scheduling\Contract\ScheduledTaskInterface;
use Careminate\Scheduling\Lock\FileLock;
$directory = sys_get_temp_dir() . '/schedule-' . bin2hex(random_bytes(8));
mkdir($directory);
try {
    $schedule = new Schedule();
    $schedule->add(new ScheduledTask('smoke', Frequency::everyMinute(), static function (): void {}));
    $scheduler = new Scheduler($schedule, new FileLock($directory), static function (string $class): ScheduledTaskInterface { throw new LogicException(); });
    $now = new DateTimeImmutable('2026-12-14T05:00:00Z');
    if ($scheduler->run($now)[0]->status !== TaskStatus::Completed || $scheduler->run($now)[0]->status !== TaskStatus::Skipped) { throw new RuntimeException('Scheduler smoke failed.'); }
    echo "Scheduling smoke test passed.\n";
} finally {
    foreach (glob($directory . '/*.lock') ?: [] as $file) { unlink($file); }
    rmdir($directory);
}
