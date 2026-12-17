<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierPart extends BaseModel
{
    protected string $tableName = 'supplier_parts';

    protected $casts = [
        'moq' => 'decimal:4',
        'pack_qty' => 'decimal:4',
        'lead_time_days' => 'integer',
        'is_primary' => 'boolean',
    ];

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