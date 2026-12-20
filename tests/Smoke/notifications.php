<?php

declare(strict_types=1);

use Careminate\Notification\Channel\ArrayChannel;
use Careminate\Notification\Notification;
use Careminate\Notification\Recipient;
use Careminate\Notification\NotificationManager;
use Careminate\Notification\NotificationDispatcher;
require dirname(__DIR__,2).'/vendor/autoload.php';
$manager = new NotificationManager(); $channel = new ArrayChannel(); $manager->register('array',$channel);
$n = new Notification('Report ready','Example report.');
$result = (new NotificationDispatcher($manager))->send(new Recipient('account:1'),$n,['array']);
if (!$result['array']->successful || count($channel->messages()) !== 1 || $channel->messages()[0]['notification']->identifier() !== $n->identifier()) { throw new RuntimeException('Notification smoke test failed.'); }
echo "Notification smoke test passed.\n";
