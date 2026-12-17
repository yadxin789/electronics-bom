<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\Material;
use ElectronicsBom\Services\WhereUsedService;
use Livewire\Component;

class WhereUsed extends Component
{
    public ?int $materialId = null;

    public function render()
    {
        $materials = Material::orderBy('part_number')->get();
        $material = $this->materialId ? Material::find($this->materialId) : null;

        return view('electronics-bom::livewire.where-used', [
            'materials' => $materials,
            'results' => $material ? app(WhereUsedService::class)->forMaterial($material) : [],
        ])->layout('electronics-bom::layouts.app', ['title' => '物料反查']);
    }
}
