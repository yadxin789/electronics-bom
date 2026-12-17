<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Services\BomValidationService;
use Livewire\Component;

class QuotePanel extends Component
{
    public int $projectId;

    public ?int $materialId = null;

    public float $moq = 1;

    public float $unitPrice = 0;

    public int $leadTime = 0;

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
    }

    public function add(): void
    {
        $this->validate([
            'materialId' => 'required|integer',
            'moq' => 'numeric|min:0.0001',
            'unitPrice' => 'numeric|min:0',
        ]);

        QuoteTier::create([
            'material_id' => (int) $this->materialId,
            'moq' => $this->moq,
            'unit_price' => $this->unitPrice,
            'lead_time_days' => $this->leadTime > 0 ? $this->leadTime : null,
        ]);

        app(BomValidationService::class)->markStale(BomProject::findOrFail($this->projectId));
        session()->flash('ebom.message', '阶梯价已添加');
    }

    public function render()
    {
        $project = BomProject::with('items.material')->findOrFail($this->projectId);

        return view('electronics-bom::livewire.parts.quote-panel', [
            'materials' => $project->items->pluck('material')->filter()->unique('id'),
            'tiers' => $this->materialId ? QuoteTier::where('material_id', $this->materialId)->get() : collect(),
        ]);
    }
}
