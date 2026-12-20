<?php

declare(strict_types=1);

use Careminate\Deployment\Check\ConfigurationCheck;
use Careminate\Deployment\DeploymentServiceProvider;
use Careminate\Deployment\Contract\DeploymentManagerInterface;
use Careminate\Deployment\DeploymentManager;
use Careminate\Encryption\Contract\EncrypterInterface;
use Careminate\Encryption\EncryptionKey;
use Careminate\Encryption\EncryptionServiceProvider;
use Careminate\Foundation\Application;
use Careminate\Mail\Address;
use Careminate\Mail\Contract\MailerInterface;
use Careminate\Mail\MailManager;
use Careminate\Mail\MailServiceProvider;
use Careminate\Mail\Queue\QueuedMailer;
use Careminate\Mail\Queue\SendMailJob;
use Careminate\Notification\Contract\RecipientResolverInterface;
use Careminate\Notification\Contract\NotificationDispatcherInterface;
use Careminate\Notification\Notification;
use Careminate\Notification\NotificationManager;
use Careminate\Notification\NotificationServiceProvider;
use Careminate\Notification\Queue\QueuedNotifier;
use Careminate\Notification\Queue\SendNotificationJob;
use Careminate\Notification\Recipient;
use Careminate\Queue\Driver\SyncDriver;
use Careminate\Queue\JobFactory;
use Careminate\Queue\JobRegistry;
use Careminate\Queue\JobRunner;
use Careminate\Queue\QueueServiceProvider;
use Careminate\RateLimiting\Contract\RateLimiterInterface;
use Careminate\RateLimiting\RateLimiter;
use Careminate\RateLimiting\Store\ArrayStore;
use Careminate\Session\SessionOptions;
use Careminate\Session\SessionServiceProvider;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

require dirname(__DIR__, 2).'/vendor/autoload.php';

function verifySecurityIntegration(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo 'PASS: ', $message, PHP_EOL;
}

// Never load the real bootstrap, credentials, database or SMTP transport.
$app = new Application(sys_get_temp_dir());
$config = $app->config();
$config->set('app', ['environment' => 'testing', 'debug' => false]);
$config->set('mail', [
    'default' => 'array',
    'from' => ['address' => 'sender@example.invalid', 'name' => 'Careminate'],
    'mailers' => ['array' => ['driver' => 'array']],
]);
$config->set('notifications', ['channels' => ['array', 'mail']]);
$key = EncryptionKey::generate('integration');
$config->set('encryption', ['active_id' => $key->id, 'key' => $key->export(), 'previous' => []]);
$c = $app->container();
$c->instance(LoggerInterface::class, new NullLogger());
$c->instance(RateLimiterInterface::class, new RateLimiter(new ArrayStore(), static fn (): int => 120));
$c->instance(RecipientResolverInterface::class, new class implements RecipientResolverInterface {
    public function resolve(string $id): ?Recipient
    {
        return $id === 'account:1' ? new Recipient($id, new Address('recipient@example.invalid')) : null;
    }
});
$app->register(EncryptionServiceProvider::class);
$app->register(SessionServiceProvider::class);
$app->register(MailServiceProvider::class);
$app->register(NotificationServiceProvider::class);
$app->register(QueueServiceProvider::class);
$app->register(DeploymentServiceProvider::class);
$app->boot();

$registry = $c->make(JobRegistry::class);
$registry->register('mail.send', SendMailJob::class);
$registry->register('notification.send', SendNotificationJob::class);
$mail = $c->make(MailManager::class);
verifySecurityIntegration($mail->mailer() === $c->make(MailerInterface::class), 'Mailer binding resolved');
verifySecurityIntegration($c->make(DeploymentManagerInterface::class) instanceof DeploymentManager, 'Deployment manager binding resolved');
verifySecurityIntegration($c->make(SessionOptions::class)->secure, 'Secure session options resolved');
$encrypter = $c->make(EncrypterInterface::class);
verifySecurityIntegration((new ConfigurationCheck($config))->check()
    && $encrypter->decrypt($encrypter->encrypt('fixture', 'integration'), 'integration') === 'fixture', 'Configured encryption and deployment checks agree');

$queue = new SyncDriver($c->make(JobFactory::class), $c->make(JobRunner::class));
$queuedMailer = new QueuedMailer($queue);
$address = new Address('recipient@example.invalid');
$message = $mail->builder()->to($address)->subject('Report')->text('Fixture')->build();
for ($i = 0; $i < 9; ++$i) {
    $id = $queuedMailer->dispatch($message);
    if (strlen($id) !== 32) {
        throw new RuntimeException('Queued mail failed.');
    }
}
echo "PASS: Registered queued mail executes\n";
$notifier = new QueuedNotifier($queue, $c->make(NotificationManager::class));
$ids = $notifier->dispatch(new Recipient('account:1'), new Notification('Report', 'Fixture'), ['mail']);
verifySecurityIntegration(strlen($ids['mail']) === 32, 'Queued notification resolves current recipient');
$result = $c->make(NotificationDispatcherInterface::class)->send(
    new Recipient('account:1', $address),
    new Notification('Report', 'Fixture'),
    ['mail'],
);
verifySecurityIntegration(!$result['mail']->successful, 'Queued and synchronous delivery share quota');
echo "Security integration smoke test passed.\n";
