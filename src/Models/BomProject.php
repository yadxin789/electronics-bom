<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BomProject extends BaseModel
{
    protected string $tableName = 'projects';

    public const DRAFT = 'draft';
    public const REVIEW = 'review';
    public const RELEASED = 'released';
    public const ARCHIVED = 'archived';

    public function items(): HasMany
    {
        return $this->hasMany(BomItem::class, 'project_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(BomSnapshot::class, 'project_id');
    }

    public function ecns(): HasMany
    {
        return $this->hasMany(EcnRecord::class, 'project_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function scopeReleased(Builder $query): Builder
    {
        return $query->where('status', self::RELEASED);
    }

    public function isReadOnly(): bool
    {
        return in_array($this->status, [self::RELEASED, self::ARCHIVED], true);
    }
}
