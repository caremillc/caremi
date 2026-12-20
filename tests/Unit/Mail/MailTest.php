<?php
 declare(strict_types=1);
 namespace Careminate\Tests\Unit\Mail;
 use Careminate\Mail\Address;
 use Careminate\Mail\Attachment;
 use Careminate\Mail\Exception\MailException;
 use Careminate\Mail\MessageBuilder;
 use Careminate\Mail\Mailer;
 use Careminate\Mail\Transport\ArrayTransport;
 use Careminate\Mail\Queue\QueuedMailer;
 use Careminate\Mail\Queue\SendMailJob;
 use Careminate\Queue\Contract\QueueInterface;
 use PHPUnit\Framework\TestCase;
 final class MailTest extends TestCase
 {
     private function builder(): MessageBuilder { return (new MessageBuilder(new Address('sender@example.invalid')))->to(new Address('recipient@example.invalid'))->subject('Report')->text('Ready'); }
     public function testArrayDelivery(): void { $t = new ArrayTransport(); $m = $this->builder()->build(); (new Mailer($t))->send($m); self::assertSame([$m], $t->messages()); $t->clear(); self::assertSame([], $t->messages()); }
     public function testInvalidAddress(): void { $this->expectException(MailException::class); new Address('invalid'); }
     public function testHeaderInjection(): void { $this->expectException(MailException::class); $this->builder()->subject("x\r\nBcc: y")->build(); }
     public function testMissingRecipient(): void { $this->expectException(MailException::class); (new MessageBuilder(new Address('sender@example.invalid')))->text('Ready')->build(); }
     public function testAttachment(): void { $a = new Attachment('report.txt', 'data'); self::assertSame([$a], $this->builder()->attach($a)->build()->attachments); }
     public function testQueueRoundTrip(): void {
         $transport = new ArrayTransport(); $job = new SendMailJob(new Mailer($transport));
         $queue = $this->createMock(QueueInterface::class);
         $queue->expects(self::once())->method('dispatch')->willReturnCallback(static function(string $name, array $payload) use ($job): string { self::assertSame('mail.send', $name); $job->handle($payload); return 'id'; });
         self::assertSame('id', (new QueuedMailer($queue))->dispatch($this->builder()->build()));
         self::assertSame('Ready', $transport->messages()[0]->text);
     }
     public function testQueuedAttachmentRejected(): void { $queue = $this->createMock(QueueInterface::class); $queue->expects(self::never())->method('dispatch'); $this->expectException(MailException::class); (new QueuedMailer($queue))->dispatch($this->builder()->attach(new Attachment('a.txt', 'a'))->build()); }
     public function testInvalidJob(): void { $this->expectException(MailException::class); (new SendMailJob(new Mailer(new ArrayTransport())))->handle([]); }
 }
