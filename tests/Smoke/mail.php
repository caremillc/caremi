<?php
 declare(strict_types=1);
 use Careminate\Mail\Address;
 use Careminate\Mail\MessageBuilder;
 use Careminate\Mail\Mailer;
 use Careminate\Mail\Transport\ArrayTransport;
 require dirname(__DIR__, 2).'/vendor/autoload.php';
 $transport = new ArrayTransport();
 $message = (new MessageBuilder(new Address('sender@example.invalid')))->to(new Address('recipient@example.invalid'))->subject('Report')->text('Ready')->build();
 (new Mailer($transport))->send($message);
 if ($transport->messages() !== [$message]) { throw new RuntimeException('Mail smoke failed.'); }
 echo "Mail smoke test passed.\n";
