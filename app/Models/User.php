<?php

declare(strict_types=1);

namespace App\Models;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;
use Careminate\Database\ORM\Relationship\RelationDefinition;

final class User extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'users',

            primaryKey: 'id',

            incrementing: true,

            timestamps: true,

            fillable: [
                'name',
                'email',
            ],

            casts: [
                'id' => AttributeCast::Integer,
                'name' => AttributeCast::String,
                'email' => AttributeCast::String,
                'created_at' => AttributeCast::String,
                'updated_at' => AttributeCast::String,
            ]
        );
    }

    /**
     * @return array<string, RelationDefinition>
     */
    public static function relationships(): array
    {
        return [
            'profile' => RelationDefinition::hasOne(
                Profile::class,
                'user_id',
                'id'
            ),

            'roles' => RelationDefinition::belongsToMany(
                Role::class,
                'role_user',
                'user_id',
                'role_id'
            ),
        ];
    }
}
