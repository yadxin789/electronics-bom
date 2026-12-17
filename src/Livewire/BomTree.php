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
        $project = BomProject::with('items.material')->findOrFail($this->projectId);
        $items = $project->items->sortBy('sort_order');
        $byParent = $items->groupBy(fn ($item): string => (string) ($item->parent_id ?? ''));

        $rows = [];

        $walk = function (string $parentKey, int $depth) use (&$walk, &$rows, $byParent): void {
            foreach ($byParent[$parentKey] ?? [] as $item) {
                $hasChildren = $byParent->has((string) $item->id);
                $expanded = (bool) ($this->open[$item->id] ?? false);

                $rows[] = [
                    'item' => $item,
                    'depth' => $depth,
                    'has_children' => $hasChildren,
                    'expanded' => $expanded,
                ];

                if ($hasChildren && $expanded) {
                    $walk((string) $item->id, $depth + 1);
                }
            }
        };

        $walk('', 0);

        return view('electronics-bom::livewire.parts.bom-tree', [
            'rows' => $rows,
            'project' => $project,
            'paths' => app(BomHierarchyService::class),
        ]);
    }
}
