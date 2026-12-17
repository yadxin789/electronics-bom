<?php

namespace ElectronicsBom\Observers;

use ElectronicsBom\Models\AlternateGroup;
use ElectronicsBom\Models\AlternateItem;
use ElectronicsBom\Models\Attachment;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\BomHierarchyService;
use ElectronicsBom\Services\DesignatorService;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

/**
 * 模型变更自动写入 ECN（B22）。
 * 正式审批与影响评估由 D10 EcnService 处理。
 */
class BomObserver
{
    public function created(object $model): void
    {
        $this->record($model, 'created');
    }

    public function updated(object $model): void
    {
        $this->record($model, 'updated');
    }

    public function deleted(object $model): void
    {
        $this->record($model, 'deleted');
    }

    public function saving(object $model): void
    {
        $this->assertFeatureForModel($model);

        if (! $model instanceof BomItem) {
            return;
        }

        $itemId = $model->exists ? (int) $model->getKey() : 0;
        $parentId = $model->parent_id !== null ? (int) $model->parent_id : null;

        app(BomHierarchyService::class)->assertNoCycle($itemId, $parentId);
        app(DesignatorService::class)->assertValid(
            $model->designators,
            $model->project_id !== null ? (int) $model->project_id : null,
            $parentId,
            $itemId > 0 ? $itemId : null
        );
    }

    protected function assertFeatureForModel(object $model): void
    {
        $feature = match (true) {
            $model instanceof AlternateGroup, $model instanceof AlternateItem => 'alternates',
            $model instanceof QuoteTier => 'quotes',
            $model instanceof Attachment => 'specs',
            default => null,
        };

        if ($feature !== null && config('electronics-bom.features.'.$feature) === false) {
            throw new InvalidArgumentException("功能 {$feature} 已被配置关闭，禁止写入。");
        }
    }

    protected function record(object $model, string $action): void
    {
        if (config('electronics-bom.features.ecn') === false) {
            return;
        }

        $projectId = $this->resolveProjectId($model);

        if ($projectId === null) {
            return;
        }

        $project = BomProject::find($projectId);

        EcnRecord::create([
            'project_id' => $projectId,
            'change_type' => class_basename($model).'_'.$action,
            'content' => sprintf('%s %s', class_basename($model), $action),
            'reason' => '系统自动记录',
            'actor_id' => Auth::id(),
            'status' => EcnRecord::EFFECTIVE,
            'effective_mode' => EcnRecord::MODE_IMMEDIATE,
            'affected_version' => $project?->version,
        ]);
    }

    protected function resolveProjectId(object $model): ?int
    {
        if ($model instanceof BomProject) {
            return (int) $model->getKey();
        }

        if ($model instanceof BomItem) {
            return $model->project_id !== null ? (int) $model->project_id : null;
        }

        if ($model instanceof AlternateGroup || $model instanceof AlternateItem || $model instanceof QuoteTier) {
            $item = BomItem::query()->where('material_id', $model->material_id)->first();

            return $item?->project_id !== null ? (int) $item->project_id : null;
        }

        return null;
    }
}
