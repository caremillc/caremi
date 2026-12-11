<?php

declare(strict_types=1);

namespace App\Models;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;
use Careminate\Database\ORM\Relationship\RelationDefinition;

final class Role extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'roles',

            fillable: [
                'name',
                'slug',
            ],

            casts: [
                'id' => AttributeCast::Integer,
                'name' => AttributeCast::String,
                'slug' => AttributeCast::String,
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
            'users' => RelationDefinition::belongsToMany(
                User::class,
                'role_user',
                'role_id',
                'user_id'
            ),
        ];
    }
}
