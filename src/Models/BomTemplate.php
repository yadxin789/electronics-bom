<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Builder;

class BomTemplate extends BaseModel
{
    protected string $tableName = 'templates';

    public const BUILTIN = 'builtin';
    public const USER = 'user';

    protected $casts = [
        'fields' => 'array',
    ];

    public function scopeBuiltin(Builder $query): Builder
    {
        return $query->where('source', self::BUILTIN);
    }

    public function scopeUserDefined(Builder $query): Builder
    {
        return $query->where('source', self::USER);
    }
}
