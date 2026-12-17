<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends BaseModel
{
    protected string $tableName = 'brands';

    public const ACTIVE = 'active';
    public const INACTIVE = 'inactive';

    protected $casts = [
        'external_id' => 'string',
    ];

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'brand_id');
    }

    public function manufacturers(): HasMany
    {
        return $this->hasMany(Manufacturer::class, 'brand_id');
    }
}