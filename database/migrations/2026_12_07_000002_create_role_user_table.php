<?php

declare(strict_types=1);

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Contract\MigrationInterface;
use Careminate\Database\Schema\Blueprint;

return new class implements MigrationInterface {
    public function up(
        ConnectionInterface $database
    ): void {
        $database->schema()->create('role_user',static function (Blueprint $table): void {
                $table->foreignId('user_id');
                $table->foreignId('role_id');
                $table->primary(['user_id','role_id',]);
                $table->index('role_id');
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
            }
        );
    }

    public function down(
        ConnectionInterface $database
    ): void {
        $database->schema()->drop('role_user');
    }
};
