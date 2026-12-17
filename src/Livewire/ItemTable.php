<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use Livewire\Component;

class ItemTable extends Component
{
    public int $projectId;

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
    }

    public function select(int $itemId): void
    {
        $this->dispatch('ebom-item-selected', itemId: $itemId);
    }

    public function render()
    {
        $project = BomProject::with('items.material')->findOrFail($this->projectId);

        return view('electronics-bom::livewire.parts.item-table', [
            'items' => $project->items,
        ]);
    }
}
