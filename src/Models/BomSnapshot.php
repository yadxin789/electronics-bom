<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class BomSnapshot extends BaseModel
{
    protected string $tableName = 'snapshots';

    protected $casts = [
        'meta' => 'array',
        'is_readonly' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(BomProject::class, 'project_id');
    }

    public function isReadOnly(): bool
    {
        return (bool) $this->is_readonly;
    }

    public function save(array $options = []): bool
    {
        if ($this->exists && $this->isReadOnly() && empty($options['ebom_allow_readonly'])) {
            throw new LogicException('快照为只读版本，不能修改。');
        }

        return parent::save($options);
    }

    public function saveMetadata(): bool
    {
        return $this->save(['ebom_allow_readonly' => true]);
    }

    public function delete(): ?bool
    {
        if ($this->isReadOnly()) {
            throw new LogicException('快照为只读版本，不能删除。');
        }

        return parent::delete();
    }

    public function forceDelete(): ?bool
    {
        if ($this->isReadOnly()) {
            throw new LogicException('快照为只读版本，不能删除。');
        }

        return parent::delete();
    }
}
