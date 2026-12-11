<?php

declare(strict_types=1);

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Contract\MigrationInterface;
use Careminate\Database\Schema\Blueprint;

return new class implements MigrationInterface {
    public function up(
        ConnectionInterface $database
    ): void {
        $database->schema()->create('profiles',static function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id');
                $table->string('display_name',150);
                $table->text('biography')->nullable();
                $table->string('city', 100)->nullable();
                $table->string('country', 100)->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();
                $table->unique('user_id');
                $table->index(['country','city',]);
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            }
        );
    }

    public function down(
        ConnectionInterface $database
    ): void {
        $database->schema()->drop('profiles');
    }
};
