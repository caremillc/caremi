<?php

declare(strict_types=1);

namespace App\Models;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;

final class Document extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'documents',
            fillable: [
                'title',
                'content',
            ],
            casts: [
                'id' => AttributeCast::Integer,
                'title' => AttributeCast::String,
                'content' => AttributeCast::String,
                'created_at' => AttributeCast::String,
                'updated_at' => AttributeCast::String,
                'deleted_at' => AttributeCast::String,
            ],
            softDeletes: true
        );
    }
}
