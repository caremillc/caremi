<?php

declare(strict_types=1);

use App\Console\Commands\GreetCommand;
use App\Console\Commands\StorageListCommand;
use Careminate\Console\CommandRegistry;
use Careminate\Database\Command\DatabaseStatusCommand;
use Careminate\Database\Migration\Command\MakeMigrationCommand;
use Careminate\Database\Migration\Command\MigrateCommand;
use Careminate\Database\Migration\Command\MigrateRollbackCommand;
use Careminate\Database\Migration\Command\MigrateStatusCommand;
use Careminate\Deployment\Console\DeployCheckCommand;
use Careminate\Deployment\Console\DownCommand;
use Careminate\Deployment\Console\UpCommand;
use Careminate\Encryption\Console\KeyGenerateCommand;
use Careminate\Health\Console\HealthCheckCommand;
use Careminate\Queue\Console\QueueFailedCommand;
use Careminate\Queue\Console\QueueRetryCommand;
use Careminate\Queue\Console\QueueWorkCommand;
use Careminate\Scheduling\Console\ScheduleListCommand;
use Careminate\Scheduling\Console\ScheduleRunCommand;

return static function (CommandRegistry $commands): void {
    $commands->register(
        GreetCommand::class
    );

    $commands->register(
        StorageListCommand::class
    );

    $commands->register(
        DatabaseStatusCommand::class
    );

    $commands->register(
        MigrateCommand::class
    );

    $commands->register(
        MigrateRollbackCommand::class
    );

    $commands->register(
        MigrateStatusCommand::class
    );

    $commands->register(
        MakeMigrationCommand::class
    );
    $commands->register(
        KeyGenerateCommand::class
    );

    $commands->register(
        QueueWorkCommand::class
    );

    $commands->register(
        QueueFailedCommand::class
    );

    $commands->register(
        QueueRetryCommand::class
    );

    $commands->register(
        ScheduleRunCommand::class
    );

    $commands->register(
        ScheduleListCommand::class
    );

    $commands->register(
        HealthCheckCommand::class
    );
    $commands->register(
        DeployCheckCommand::class
    );

    $commands->register(
        DownCommand::class
    );

    $commands->register(
        UpCommand::class
    );
};
