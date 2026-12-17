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

    /** @var array<string, array{project_id: int, change_type: string, content: string, count: int}> */
    protected static array $buffer = [];

    protected static bool $flushRegistered = false;

    protected function record(object $model, string $action): void
    {
        if (config('electronics-bom.features.ecn') === false) {
            return;
        }

        $mode = (string) config('electronics-bom.ecn_auto_log', 'summary');

        if ($mode === 'off') {
            return;
        }

        // 只写「验证状态 / 校验和 / 生效区间」这类台账字段时不记 ECN，避免 markStale 刷屏
        if ($model instanceof BomProject && $action === 'updated' && ! $model->wasChanged(['status', 'version'])) {
            return;
        }

        $projectId = $this->resolveProjectId($model);

        if ($projectId === null) {
            return;
        }

        $changeType = class_basename($model).'_'.$action;
        $content = sprintf('%s %s', class_basename($model), $action);

        if ($mode === 'full') {
            $this->write($projectId, $changeType, $content);

            return;
        }

        $this->buffer($projectId, $changeType, $content);
    }

    /**
     * 清空合并缓冲（测试隔离用）。
     */
    public static function resetBuffer(): void
    {
        self::$buffer = [];
        self::$flushRegistered = false;
    }

    protected function buffer(int $projectId, string $changeType, string $content): void
    {
        $key = $projectId.'|'.$changeType;

        if (isset(self::$buffer[$key])) {
            self::$buffer[$key]['count']++;

            return;
        }

        self::$buffer[$key] = [
            'project_id' => $projectId,
            'change_type' => $changeType,
            'content' => $content,
            'count' => 1,
        ];

        if (! self::$flushRegistered) {
            self::$flushRegistered = true;
            app()->terminating(fn () => self::flush());
        }
    }

    /**
     * 把合并后的自动记录写库（请求结束时调用，也可在测试中手动调用）。
     */
    public static function flush(): void
    {
        $buffer = self::$buffer;
        self::$buffer = [];
        self::$flushRegistered = false;

        foreach ($buffer as $entry) {
            if ($entry['count'] > 1) {
                $entry['content'] .= sprintf('（本页合并 %d 次）', $entry['count']);
            }

            (new self())->write($entry['project_id'], $entry['change_type'], $entry['content']);
        }
    }

    protected function write(int $projectId, string $changeType, string $content): void
    {
        $project = BomProject::find($projectId);

        EcnRecord::create([
            'project_id' => $projectId,
            'change_type' => $changeType,
            'content' => $content,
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
