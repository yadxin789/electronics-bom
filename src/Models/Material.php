<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Material extends BaseModel
{
    protected string $tableName = 'materials';

    public const SAMPLE = 'sample';
    public const PRODUCTION = 'production';
    public const OBSOLETE = 'obsolete';

    protected $casts = [
        'parameters' => 'array',
    ];

    public function mpns(): HasMany
    {
        return $this->hasMany(MaterialMpn::class, 'material_id');
    }

    public function supplierParts(): HasMany
    {
        return $this->hasMany(SupplierPart::class, 'material_id');
    }

    public function quoteTiers(): HasMany
    {
        return $this->hasMany(QuoteTier::class, 'material_id');
    }

    public function alternateGroup(): HasOne
    {
        return $this->hasOne(AlternateGroup::class, 'material_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function scopeByPartNumber(Builder $query, string $partNumber): Builder
    {
        return $query->where('part_number', $partNumber);
    }
}
