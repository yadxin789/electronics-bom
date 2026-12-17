<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 文档与业务对象的关联。linkable_type 存短名，避免宿主类名迁移时数据失效。
 */
class DocumentLink extends BaseModel
{
    protected string $tableName = 'document_links';

    /** 支持挂载的对象类型。 */
    public const TARGETS = [
        'material' => '物料',
        'project' => 'BOM 工程',
        'item' => 'BOM 行',
        'ecn' => '变更单',
        'supplier' => '供应商',
    ];

    protected $casts = [
        'document_id' => 'integer',
        'linkable_id' => 'integer',
        'created_by' => 'integer',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public static function modelFor(string $type): ?string
    {
        return match ($type) {
            'material' => Material::class,
            'project' => BomProject::class,
            'item' => BomItem::class,
            'ecn' => EcnRecord::class,
            'supplier' => Supplier::class,
            default => null,
        };
    }

    public function targetTypeLabel(): string
    {
        return self::TARGETS[$this->linkable_type] ?? $this->linkable_type;
    }

    /** 关联对象（可能已被删除，返回 null）。 */
    public function target(): ?BaseModel
    {
        $class = self::modelFor($this->linkable_type);

        return $class ? $class::query()->find($this->linkable_id) : null;
    }

    /** 给人看的对象描述，例如 “电源板 DL-120W · R12”。 */
    public function targetLabel(): string
    {
        $target = $this->target();

        if (! $target) {
            return $this->targetTypeLabel().' #'.$this->linkable_id.'（已删除）';
        }

        return match ($this->linkable_type) {
            'material' => trim(($target->display_part_number ?? '').' '.($target->name ?? '')),
            'project' => trim(($target->name ?? '').' '.($target->version ?? '')),
            'item' => trim(implode(',', (array) ($target->designators ?? [])).' '.(optional($target->material)->name ?? '')),
            'ecn' => 'ECN #'.$target->id.' '.($target->change_type ?? ''),
            'supplier' => trim(($target->code ?? '').' '.($target->name ?? '')),
            default => '#'.$this->linkable_id,
        };
    }
}