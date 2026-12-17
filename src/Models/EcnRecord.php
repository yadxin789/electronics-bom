<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class EcnRecord extends BaseModel
{
    protected string $tableName = 'ecn_records';

    public const DRAFT = 'draft';
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const EFFECTIVE = 'effective';

    public const MODE_IMMEDIATE = 'immediate';
    public const MODE_DATE = 'date';
    public const MODE_BATCH = 'batch';

    protected $casts = [
        'effective_date' => 'date',
        'disposal_due_date' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(BomProject::class, 'project_id');
    }

    /**
     * ECN 只可追加，不可删除（审厂要求）。
     */
    public function delete(): ?bool
    {
        throw new LogicException('ECN 记录不可删除，只能追加。');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('ECN 记录不可删除，只能追加。');
    }
}
