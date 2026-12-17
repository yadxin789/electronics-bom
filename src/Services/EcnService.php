<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Events\EcnEffective;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Models\EcnRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * ECN（D10）：记录、审批回推、生效升版、生效快照与事件。
 */
class EcnService
{
    /** 合法状态流转（其余一律拒绝）。 */
    public const TRANSITIONS = [
        EcnRecord::DRAFT => [EcnRecord::PENDING],
        EcnRecord::PENDING => [EcnRecord::APPROVED, EcnRecord::REJECTED],
        EcnRecord::APPROVED => [EcnRecord::EFFECTIVE],
        EcnRecord::REJECTED => [],
        EcnRecord::EFFECTIVE => [],
    ];

    public function canTransition(EcnRecord $ecn, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$ecn->status] ?? [], true);
    }

    /**
     * 状态流转入口（宿主审批回推也走这里）：非法流转直接抛错。
     */
    public function transition(EcnRecord $ecn, string $to, ?int $approverId = null, ?string $note = null): EcnRecord
    {
        if (! $this->canTransition($ecn, $to)) {
            throw new LogicException("ECN 不能从 {$ecn->status} 流转到 {$to}。");
        }

        if ($to === EcnRecord::APPROVED || $to === EcnRecord::REJECTED) {
            $this->approve($ecn, $to === EcnRecord::APPROVED, $approverId, $note);

            return $ecn;
        }

        if ($to === EcnRecord::EFFECTIVE) {
            $this->markEffective($ecn);

            return $ecn;
        }

        $ecn->status = $to;
        $ecn->save();

        return $ecn;
    }
    public function record(
        BomProject $project,
        string $changeType,
        string $content,
        ?string $reason = null,
        array $extra = []
    ): EcnRecord {
        return EcnRecord::create(array_merge([
            'project_id' => $project->id,
            'change_type' => $changeType,
            'content' => $content,
            'reason' => $reason,
            'actor_id' => Auth::id(),
            'status' => EcnRecord::EFFECTIVE,
            'effective_mode' => EcnRecord::MODE_IMMEDIATE,
            'affected_version' => $project->version,
        ], $extra));
    }

    public function approve(EcnRecord $ecn, bool $approved, ?int $approverId = null, ?string $note = null): void
    {
        $ecn->status = $approved ? EcnRecord::APPROVED : EcnRecord::REJECTED;
        $ecn->approver_id = $approverId ?? Auth::id();
        $ecn->approval_note = $note;
        $ecn->save();
    }

    public function markEffective(EcnRecord $ecn): void
    {
        if ($ecn->status === EcnRecord::EFFECTIVE) {
            return;
        }

        if (in_array($ecn->status, [EcnRecord::DRAFT, EcnRecord::REJECTED], true)) {
            throw new LogicException("状态为 {$ecn->status} 的 ECN 不能直接生效，请先提交审批。");
        }

        $effectiveFrom = $ecn->effective_mode === EcnRecord::MODE_DATE && $ecn->effective_date
            ? $ecn->effective_date->toDateString()
            : null;

        DB::transaction(function () use ($ecn, $effectiveFrom): void {
            $project = BomProject::query()->find($ecn->project_id);

            if ($project !== null) {
                $nextVersion = $this->nextVersion((string) $project->version);
                $project->version = $nextVersion;
                $project->effective_from = $effectiveFrom ?: $project->effective_from;
                $project->effective_to = null;
                if ($project->status === BomProject::RELEASED) {
                    // 新版本生效后回到草稿，旧版本仍由只读快照锁定，需重新评审发布
                    $project->status = BomProject::DRAFT;
                }
                $project->saveQuietly();
                $ecn->affected_version = $nextVersion;
            }

            $ecn->status = EcnRecord::EFFECTIVE;
            $ecn->saveQuietly();
        });

        if ($effectiveFrom !== null) {
            $this->closePreviousVersion($ecn, $effectiveFrom);
        }

        // 生效即留档：生成只读快照（立即 / 指定日期 / 批次三种模式一致）
        $this->createEffectiveSnapshot($ecn, $effectiveFrom);

        event(new EcnEffective(
            $ecn->id,
            (int) $ecn->project_id,
            (string) $ecn->affected_version
        ));
    }

    /** 生效快照：只读、带校验和，并回写到 ECN.snapshot_id。 */
    protected function createEffectiveSnapshot(EcnRecord $ecn, ?string $effectiveFrom): void
    {
        $project = BomProject::query()->find($ecn->project_id);

        if (! $project) {
            return;
        }

        $snapshot = app(SnapshotService::class)->create($project);

        if ($effectiveFrom !== null) {
            $meta = $snapshot->meta;
            $meta['effective_from'] = $effectiveFrom;
            $snapshot->meta = $meta;
            $snapshot->saveMetadata();
        }

        $ecn->snapshot_id = $snapshot->id;
        $ecn->saveQuietly();
    }

    /**
     * 新版本按日期生效时，把上一发布版本的生效截止日锁到生效前一天（只写快照 meta，快照仍只读）。
     */
    protected function closePreviousVersion(EcnRecord $ecn, string $effectiveFrom): void
    {
        $previous = BomSnapshot::query()
            ->where('project_id', $ecn->project_id)
            ->latest('id')
            ->first();

        if ($previous === null) {
            return;
        }

        $meta = $previous->meta ?? [];
        $meta['effective_to'] = Carbon::parse($effectiveFrom)->subDay()->toDateString();
        $previous->meta = $meta;
        $previous->saveMetadata();
    }

    protected function nextVersion(string $version): string
    {
        if (preg_match('/^(\d+)\.(\d+)\.(\d+)$/', $version, $matches) === 1) {
            return $matches[1].'.'.$matches[2].'.'.((int) $matches[3] + 1);
        }

        if (preg_match('/^(\d+)\.(\d+)$/', $version, $matches) === 1) {
            return $matches[1].'.'.((int) $matches[2] + 1).'.0';
        }

        return $version.'-rev';
    }
}
