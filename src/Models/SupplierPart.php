<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierPart extends BaseModel
{
    protected string $tableName = 'supplier_parts';

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function quoteTiers(): HasMany
    {
        return $this->hasMany(QuoteTier::class, 'supplier_part_id');
    }
}
