<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Events\EcnEffective;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Models\EcnRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * ECN（D10）：记录、审批回推、生效升版与事件。
 */
class EcnService
{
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

        event(new EcnEffective(
            $ecn->id,
            (int) $ecn->project_id,
            (string) $ecn->affected_version
        ));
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
