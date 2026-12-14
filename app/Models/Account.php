<?php

declare(strict_types=1);

namespace App\Models;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;

final class Account extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'accounts',
            fillable: ['email'],
            casts: [
                'id' => AttributeCast::Integer,
                'email' => AttributeCast::String,
                'password_hash' => AttributeCast::String,
                'active' => AttributeCast::Boolean,
            ],
            hidden: ['password_hash']
        );
    }
}
