<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Manufacturer extends BaseModel
{
    protected string $tableName = 'manufacturers';

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function mpns(): HasMany
    {
        return $this->hasMany(MaterialMpn::class, 'manufacturer_id');
    }
}