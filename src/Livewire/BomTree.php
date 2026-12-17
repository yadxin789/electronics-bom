<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomHierarchyService;
use Livewire\Component;

class BomTree extends Component
{
    public int $projectId;

    public array $open = [];

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
    }

    public function toggle(int $id): void
    {
        $this->open[$id] = ! ($this->open[$id] ?? false);
    }

    public function render()
    {
        $project = BomProject::findOrFail($this->projectId);
        $tree = app(BomHierarchyService::class)->tree($project);

        return view('electronics-bom::livewire.parts.bom-tree', [
            'tree' => $tree,
            'project' => $project,
        ]);
    }
}
