<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialView extends BaseModel
{
    protected string $tableName = 'material_views';

    protected $casts = [
        'material_id' => 'integer',
        'user_id' => 'integer',
        'views' => 'integer',
        'viewed_at' => 'datetime',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }
}