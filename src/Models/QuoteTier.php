<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteTier extends BaseModel
{
    protected string $tableName = 'quote_tiers';

    protected $casts = [
        'moq' => 'float',
        'unit_price' => 'float',
        'tax_included' => 'bool',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function supplierPart(): BelongsTo
    {
        return $this->belongsTo(SupplierPart::class, 'supplier_part_id');
    }
}
