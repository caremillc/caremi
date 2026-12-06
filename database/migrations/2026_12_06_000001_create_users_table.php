<?php

declare(strict_types=1);

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Contract\MigrationInterface;
use Careminate\Database\Migration\Exception\MigrationException;

return new class implements MigrationInterface {
    public function up(
        ConnectionInterface $database
    ): void {
        $sql = match ($database->driver()) {
            'sqlite' =>
                'CREATE TABLE users (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name VARCHAR(150) NOT NULL,
                    email VARCHAR(254) NOT NULL UNIQUE,
                    created_at DATETIME NOT NULL
                        DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL
                        DEFAULT CURRENT_TIMESTAMP
                )',

            'mysql' =>
                'CREATE TABLE users (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    name VARCHAR(150) NOT NULL,
                    email VARCHAR(254) NOT NULL,
                    created_at TIMESTAMP NOT NULL
                        DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NOT NULL
                        DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY users_email_unique (email)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

            default => throw new MigrationException(
                'Unsupported users migration database driver.'
            ),
        };

        $database->execute($sql);
    }

    public function down(
        ConnectionInterface $database
    ): void {
        $database->execute(
            'DROP TABLE users'
        );
    }
};
