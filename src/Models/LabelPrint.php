<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 标签打印台账：谁在什么时候打了哪种规格、几份。
 */
class LabelPrint extends BaseModel
{
    protected string $tableName = 'label_prints';

    public $timestamps = false;

    protected $casts = [
        'copies' => 'integer',
        'created_at' => 'datetime',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }
}