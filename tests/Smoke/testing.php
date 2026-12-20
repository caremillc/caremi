<?php

declare(strict_types=1);
use Careminate\Testing\Fake\FakeEventDispatcher;
require dirname(__DIR__, 2) . '/vendor/autoload.php';
$fake = new FakeEventDispatcher();
$event = new stdClass();
if ($fake->dispatch($event) !== $event || $fake->events() !== [$event]) { throw new RuntimeException('Event recording failed.'); }
$fake->clear();
if ($fake->events() !== []) { throw new RuntimeException('Reset failed.'); }
echo "Testing smoke test passed.\n";