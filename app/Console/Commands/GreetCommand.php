<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\ExitCode;
use Psr\Log\LoggerInterface;

final class GreetCommand implements CommandInterface
{
    public function __construct(
        private readonly RepositoryInterface $config,
        private readonly LoggerInterface $logger
    ) {
    }

    public static function name(): string
    {
        return 'app:greet';
    }

    public static function description(): string
    {
        return 'Display an application greeting.';
    }

    public static function usage(): string
    {
        return 'php careminate app:greet '
            . '[name] [--uppercase]';
    }

    public static function maxArguments(): int
    {
        return 1;
    }

    /**
     * @return array<string, bool>
     */
    public static function options(): array
    {
        return [
            'uppercase' => false,
        ];
    }

    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $default = $this->config->get(
            'app.name',
            'Careminate'
        );

        if (!is_string($default)) {
            $default = 'Careminate';
        }

        $name = $input->argument(
            0,
            $default
        ) ?? $default;

        $name = preg_replace(
            '/[\x00-\x1F\x7F]/',
            '?',
            $name
        ) ?? 'Careminate';

        $message = 'Hello, ' . $name;

        if ($input->hasOption('uppercase')) {
            $message = strtoupper($message);
        }

        $output->writeln($message);

        $this->logger->info(
            'Application greeting command executed.',
            [
                'command' => self::name(),
            ]
        );

        return ExitCode::Success->value;
    }
}
