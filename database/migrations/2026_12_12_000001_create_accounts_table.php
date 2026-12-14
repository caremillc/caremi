<?php

declare(strict_types=1);

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Contract\MigrationInterface;
use Careminate\Database\Schema\Blueprint;
return new class implements MigrationInterface {
    public function up(ConnectionInterface $connection): void
    {
        $connection->schema()->create('accounts', static function (Blueprint $table): void {
            $table->id();
            $table->string('email', 254)->unique();
            $table->string('password_hash', 255);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }
    public function down(ConnectionInterface $connection): void { $connection->schema()->dropIfExists('accounts'); }
};
