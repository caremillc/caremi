<?php

declare(strict_types=1);
use App\Events\ReportGenerated;
use Careminate\Event\EventDispatcher;
use Careminate\Event\ListenerProvider;
use Careminate\Event\ListenerRegistry;
require dirname(__DIR__, 2) . '/vendor/autoload.php';
$registry = new ListenerRegistry();
$trace = [];
$registry->listen(ReportGenerated::class, static function (ReportGenerated $event) use (&$trace): void { $trace[] = $event->reportId; });
$registry->listen(ReportGenerated::class, static function (ReportGenerated $event) use (&$trace): void { $trace[] = 'first'; }, 10);
$dispatcher = new EventDispatcher(new ListenerProvider($registry, static fn (string $class): object => throw new LogicException('Unexpected class resolution.')));
$event = new ReportGenerated('example');
if ($dispatcher->dispatch($event) !== $event || $trace !== ['first', 'example']) {
    throw new RuntimeException('Event dispatcher smoke test failed.');
}
echo "Event dispatcher smoke test passed.\n";
