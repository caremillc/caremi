<?php

declare(strict_types=1);

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Contract\MigrationInterface;
use Careminate\Database\Schema\Blueprint;

return new class implements MigrationInterface {
    public function up(
        ConnectionInterface $database
    ): void {
        $database->schema()->create('roles',static function (Blueprint $table): void {
                $table->id();
                $table->string('name', 100);
                $table->string('slug', 100)->unique();
                $table->timestamps();
            }
        );
    }

    public function down(
        ConnectionInterface $database
    ): void {
        $database->schema()->drop('roles');
    }
};

