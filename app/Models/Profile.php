<?php

declare(strict_types=1);

namespace App\Models;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;
use Careminate\Database\ORM\Relationship\RelationDefinition;

final class Profile extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'profiles',

            primaryKey: 'id',

            incrementing: true,

            timestamps: true,

            fillable: [
                'user_id',
                'display_name',
                'biography',
                'city',
                'country',
                'active',
            ],

            casts: [
                'id' => AttributeCast::Integer,
                'user_id' => AttributeCast::Integer,
                'display_name' => AttributeCast::String,
                'biography' => AttributeCast::String,
                'city' => AttributeCast::String,
                'country' => AttributeCast::String,
                'active' => AttributeCast::Boolean,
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
            'user' => RelationDefinition::belongsTo(
                User::class,
                'user_id',
                'id'
            ),
        ];
    }
}
