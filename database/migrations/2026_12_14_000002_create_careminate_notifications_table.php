<?php

declare(strict_types=1);

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Contract\MigrationInterface;
return new class implements MigrationInterface {
    public function up(ConnectionInterface $connection): void
    {
        $suffix = $connection->driver() === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin' : '';
        $connection->execute('CREATE TABLE careminate_notifications (id VARCHAR(32) NOT NULL, recipient_id VARCHAR(128) NOT NULL, subject VARCHAR(200) NOT NULL, body TEXT NOT NULL, created_at BIGINT NOT NULL, read_at BIGINT NULL, PRIMARY KEY (recipient_id, id))'.$suffix);
        $connection->execute('CREATE INDEX careminate_notifications_read_idx ON careminate_notifications (recipient_id, read_at, created_at)');
    }
    public function down(ConnectionInterface $connection): void { $connection->execute('DROP TABLE careminate_notifications'); }
};
