<?php

declare(strict_types=1);

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Contract\MigrationInterface;
use Careminate\Database\Schema\Blueprint;

return new class implements MigrationInterface {
    public function up(
        ConnectionInterface $connection
    ): void {
        $connection->schema()->create(
            'documents',
            static function (Blueprint $table): void {
                $table->id();
                $table->string('title', 255);
                $table->text('content')->nullable();
                $table->timestamp('deleted_at')->nullable();
                $table->timestamps();
                $table->index('deleted_at');
            }
        );
    }

    public function down(
        ConnectionInterface $connection
    ): void {
        $connection->schema()
            ->dropIfExists('documents');
    }
};
