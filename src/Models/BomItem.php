<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BomItem extends BaseModel
{
    protected string $tableName = 'items';

    public const FLAG_OPTIONAL = 'optional';
    public const FLAG_CONSUMABLE = 'consumable';
    public const FLAG_INHERITED = 'inherited';
    public const FLAG_EXCLUDE_COST = 'exclude_from_cost';
    public const FLAG_HIDE_IN_QUOTE = 'hide_in_quote';

    protected $casts = [
        'designators' => 'array',
        'flags' => 'array',
        'quantity' => 'float',
        'attrition' => 'float',
        'setup_quantity' => 'float',
        'rounding_multiple' => 'float',
        'piece_count' => 'float',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(BomProject::class, 'project_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * 判断是否带有指定条目标记。
     */
    public function hasFlag(string $flag): bool
    {
        return in_array($flag, $this->flags ?? [], true);
    }
}
