<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends BaseModel
{
    protected string $tableName = 'suppliers';

    public function supplierParts(): HasMany
    {
        return $this->hasMany(SupplierPart::class, 'supplier_id');
    }
}
