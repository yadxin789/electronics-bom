<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Services\SnapshotService;
use Livewire\Component;

/**
 * 版本时间轴：把发布快照与生效变更按时间排成一条线，能看出“哪次变更产生了哪个版本”。
 */
class ProjectTimeline extends Component
{
    public BomProject $project;

    public function mount(BomProject $project): void
    {
        $this->project = $project;
    }

    public function render()
    {
        $snapshots = BomSnapshot::query()
            ->where('project_id', $this->project->id)
            ->orderByDesc('id')
            ->get();

        $ecns = EcnRecord::query()
            ->where('project_id', $this->project->id)
            ->orderByDesc('id')
            ->get();

        $snapshotService = app(SnapshotService::class);

        $entries = [];

        foreach ($snapshots as $snapshot) {
            $entries[] = [
                'kind' => 'snapshot',
                'at' => $snapshot->created_at,
                'title' => $snapshot->version,
                'subtitle' => '发布快照 · '.count($snapshot->meta['items'] ?? []).' 行',
                'state' => $snapshotService->verifyIntegrity($snapshot) ? 'ok' : 'tampered',
                'badge' => $snapshotService->verifyIntegrity($snapshot) ? '完整' : '异常',
                'snapshot_id' => $snapshot->id,
                'ecn_id' => null,
            ];
        }

        foreach ($ecns as $ecn) {
            if ($ecn->status !== EcnRecord::EFFECTIVE) {
                continue;
            }

            $entries[] = [
                'kind' => 'ecn',
                'at' => $ecn->updated_at,
                'title' => 'ECN #'.$ecn->id.' · '.($ecn->affected_version ?: '—'),
                'subtitle' => mb_substr((string) $ecn->content, 0, 60),
                'state' => 'ecn',
                'badge' => $ecn->effective_mode === EcnRecord::MODE_DATE
                    ? '日期生效 '.$ecn->effective_date?->toDateString()
                    : ($ecn->effective_mode === EcnRecord::MODE_BATCH ? '批次生效 '.$ecn->effective_batch : '立即生效'),
                'snapshot_id' => $ecn->snapshot_id,
                'ecn_id' => $ecn->id,
            ];
        }

        usort($entries, fn (array $a, array $b): int => ($b['at']?->timestamp ?? 0) <=> ($a['at']?->timestamp ?? 0));

        return view('electronics-bom::livewire.projects.timeline', [
            'entries' => $entries,
            'snapshots' => $snapshots,
        ])->layout('electronics-bom::layouts.app', ['title' => '版本时间轴 · '.$this->project->name]);
    }
}