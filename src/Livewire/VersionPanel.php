<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\BomSnapshot;
use Livewire\Attributes\On;
use ElectronicsBom\Support\AuthorizesBomActions;
use Livewire\Component;

/**
 * 生效区间与版本锁定（D09/FR-BOM-16）：维护当前版本生效起止日，展示只读版本历史。
 */
class VersionPanel extends Component
{
    use AuthorizesBomActions;

    public int $projectId;

    public string $effectiveFrom = '';

    public string $effectiveTo = '';

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
        $this->syncDates();
    }

    /**
     * 版本或生效区间被 ECN 生效改过之后，重新读取工程上的日期。
     */
    #[On('ebom-project-updated')]
    public function syncDates(): void
    {
        $project = BomProject::findOrFail($this->projectId);
        $this->effectiveFrom = (string) ($project->effective_from ?? '');
        $this->effectiveTo = (string) ($project->effective_to ?? '');
    }

    public function save(): void
    {
        $this->authorizeBom();
        $this->validate([
            'effectiveFrom' => 'nullable|date',
            'effectiveTo' => 'nullable|date|after_or_equal:effectiveFrom',
        ], [], [
            'effectiveFrom' => '生效起始日',
            'effectiveTo' => '生效截止日',
        ]);

        $project = BomProject::findOrFail($this->projectId);

        if ($project->status === BomProject::RELEASED
            && (string) ($project->effective_from ?? '') !== ''
            && $this->effectiveFrom !== (string) $project->effective_from) {
            session()->flash('ebom.error', '已发布版本的生效起始日已锁定，如需变更请走 ECN 升版。');

            return;
        }

        $project->effective_from = $this->effectiveFrom !== '' ? $this->effectiveFrom : null;
        $project->effective_to = $this->effectiveTo !== '' ? $this->effectiveTo : null;
        $project->save();

        session()->flash('ebom.message', '生效区间已保存');
    }

    public function render()
    {
        $project = BomProject::findOrFail($this->projectId);

        $versions = BomSnapshot::query()
            ->where('project_id', $this->projectId)
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (BomSnapshot $snapshot): array => [
                'version' => (string) ($snapshot->meta['project']['version'] ?? $snapshot->version),
                'snapshot_version' => $snapshot->version,
                'checksum' => substr((string) $snapshot->checksum, 0, 12),
                'released_at' => $snapshot->created_at?->format('Y-m-d H:i'),
                'effective_to' => $snapshot->meta['effective_to'] ?? null,
                'readonly' => $snapshot->isReadOnly(),
            ]);

        return view('electronics-bom::livewire.parts.version-panel', [
            'project' => $project,
            'versions' => $versions,
            'locked' => $project->isReadOnly(),
        ])->layout('electronics-bom::layouts.app', ['title' => '生效区间与版本']);
    }
}
