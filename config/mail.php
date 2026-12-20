<?php
 declare(strict_types=1);
 use Careminate\Environment\Contract\RepositoryInterface;
 return static function (RepositoryInterface $environment): array {
     return [
         'default' => $environment->get('MAIL_MAILER', 'log'),
         'from' => ['address' => $environment->get('MAIL_FROM_ADDRESS', 'no-reply@example.invalid'), 'name' => $environment->get('MAIL_FROM_NAME', 'Careminate')],
         'mailers' => [
             'array' => ['driver' => 'array'],
             'log' => ['driver' => 'log'],
             'smtp' => ['driver' => 'smtp', 'host' => $environment->get('MAIL_HOST', ''), 'port' => $environment->integer('MAIL_PORT', 465), 'username' => $environment->get('MAIL_USERNAME', ''), 'password' => $environment->get('MAIL_PASSWORD', '')],
         ],
     ];
 };
