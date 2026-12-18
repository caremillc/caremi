<?php

declare(strict_types=1);

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Contract\MigrationInterface;
return new class implements MigrationInterface {
    public function up(ConnectionInterface $connection): void
    {
        $suffix = $connection->driver() === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
        $connection->execute('CREATE TABLE careminate_jobs (id VARCHAR(32) PRIMARY KEY NOT NULL, name VARCHAR(100) NOT NULL, payload MEDIUMTEXT NOT NULL, attempts INTEGER NOT NULL, max_attempts INTEGER NOT NULL, backoff INTEGER NOT NULL, lease_seconds INTEGER NOT NULL, available_at BIGINT NOT NULL, reserved_until BIGINT NOT NULL, token VARCHAR(32) NULL, failed_at BIGINT NULL)' . $suffix);
        $connection->execute('CREATE INDEX careminate_jobs_available_idx ON careminate_jobs (failed_at, available_at, reserved_until)');
    }
    public function down(ConnectionInterface $connection): void { $connection->execute('DROP TABLE careminate_jobs'); }
};
