<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\Exception\InvalidInputException;
use Careminate\Console\ExitCode;
use Careminate\Filesystem\Contract\FilesystemManagerInterface;

final class StorageListCommand implements CommandInterface
{
    public function __construct(
        private readonly FilesystemManagerInterface $storage
    ) {
    }

    public static function name(): string
    {
        return 'storage:list';
    }

    public static function description(): string
    {
        return 'List entries in a configured storage disk.';
    }

    public static function usage(): string
    {
        return 'php careminate storage:list '
            . '[directory] [--disk=local] [--json]';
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
            'disk' => true,
            'json' => false,
        ];
    }

    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $disk = $input->option('disk');

        if (
            $disk !== null
            && (
                !is_string($disk)
                || trim($disk) === ''
            )
        ) {
            throw new InvalidInputException(
                'A valid disk name is required.'
            );
        }

        $filesystem = $this->storage->disk(
            $disk
        );

        $directory = $input->argument(0, '') ?? '';

        $entries = $filesystem->listing(
            $directory
        );

        if ($input->hasOption('json')) {
            $output->writeln(
                json_encode(
                    $entries,
                    JSON_THROW_ON_ERROR
                    | JSON_INVALID_UTF8_SUBSTITUTE
                    | JSON_PRETTY_PRINT
                    | JSON_UNESCAPED_SLASHES
                    | JSON_UNESCAPED_UNICODE
                )
            );

            return ExitCode::Success->value;
        }

        $output->writeln(
            'Storage disk: ' . ($disk ?? 'default')
        );

        $output->writeln(
            'Directory: ' . ($directory ?: '/')
        );

        $output->writeln();

        foreach ($entries as $entry) {
            $output->writeln($entry);
        }

        $output->writeln();

        $output->writeln(
            sprintf(
                'Total entries: %d',
                count($entries)
            )
        );

        return ExitCode::Success->value;
    }
}
