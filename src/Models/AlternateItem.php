<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlternateItem extends BaseModel
{
    protected string $tableName = 'alternate_items';

    public const FULL = 'full';
    public const LIMITED = 'limited';

    protected $casts = [
        'min_qty' => 'float',
        'max_qty' => 'float',
        'reviewed_at' => 'datetime',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(AlternateGroup::class, 'group_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    /**
     * limited 替代必须填写限制备注。
     */
    public function needsLimitationNote(): bool
    {
        return $this->level === self::LIMITED && blank($this->limitation_note);
    }
}
