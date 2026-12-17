<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AlternateGroup extends BaseModel
{
    protected string $tableName = 'alternate_groups';

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AlternateItem::class, 'group_id');
    }
}
