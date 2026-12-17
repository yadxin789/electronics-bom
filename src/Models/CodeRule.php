<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodeRule extends BaseModel
{
    protected string $tableName = 'code_rules';

    protected $casts = [
        'next_serial' => 'integer',
        'serial_length' => 'integer',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class, 'category_id');
    }
}