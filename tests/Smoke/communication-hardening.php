<?php

declare(strict_types=1);

use Careminate\Mail\Address;
use Careminate\Mail\Exception\MailException;
use Careminate\Mail\Mailer;
use Careminate\Mail\Message;
use Careminate\Mail\Transport\ArrayTransport;
use Careminate\Notification\Channel\ArrayChannel;
use Careminate\Notification\Notification;
use Careminate\Notification\NotificationDispatcher;
use Careminate\Notification\NotificationManager;
use Careminate\Notification\Recipient;
use Careminate\RateLimiting\RateLimit;
use Careminate\RateLimiting\RateLimiter;
use Careminate\RateLimiting\Store\ArrayStore;
use Careminate\Security\Communication\DeliveryThrottle;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$throttle = new DeliveryThrottle(new RateLimiter(new ArrayStore(), static fn (): int => 120), new RateLimit(10, 60), new RateLimit(1, 60));
$sender = new Address('sender@example.invalid');
$recipient = new Address('recipient@example.invalid');
$transport = new ArrayTransport();
$mailer = new Mailer($transport, $throttle, $sender);
$message = new Message($sender, [$recipient], 'Report ready', 'Example content');
$mailer->send($message);
try {
    $mailer->send($message);
    throw new RuntimeException('Expected mail quota rejection.');
} catch (MailException) {
    if (count($transport->messages()) !== 1) {
        throw new RuntimeException('Mail delivery limit failed.');
    }
}
echo "PASS: Mail delivery quota enforced\n";

try {
    new Message($sender, [$recipient], "Report\r\nBcc: other@example.invalid", 'Content');
    throw new RuntimeException('Expected invalid header rejection.');
} catch (MailException) {
    echo "PASS: Header injection rejected\n";
}

$manager = new NotificationManager(['array'], $throttle);
$channel = new ArrayChannel();
$manager->register('array', $channel);
$dispatcher = new NotificationDispatcher($manager);
$target = new Recipient('account:1');
$notification = new Notification('Report ready', 'Example content');
if (!$dispatcher->send($target, $notification, ['array'])['array']->successful
    || $dispatcher->send($target, $notification, ['array'])['array']->successful
    || count($channel->messages()) !== 1) {
    throw new RuntimeException('Notification delivery quota failed.');
}
echo "PASS: Notification delivery quota enforced\n";
echo "Communication hardening smoke test passed.\n";
