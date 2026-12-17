<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartNumberAlias extends BaseModel
{
    protected string $tableName = 'part_number_aliases';

    public const LEGACY = 'legacy';
    public const EXTERNAL = 'external';
    public const SUPPLIER = 'supplier';

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }
}