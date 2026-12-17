<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Events\EcnEffective;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\EcnRecord;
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

        DB::transaction(function () use ($ecn): void {
            $project = BomProject::query()->find($ecn->project_id);

            if ($project !== null) {
                $nextVersion = $this->nextVersion((string) $project->version);
                $project->version = $nextVersion;
                $project->saveQuietly();
                $ecn->affected_version = $nextVersion;
            }

            $ecn->status = EcnRecord::EFFECTIVE;
            $ecn->saveQuietly();
        });

        event(new EcnEffective(
            $ecn->id,
            (int) $ecn->project_id,
            (string) $ecn->affected_version
        ));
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
