<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\AlternateGroup;
use ElectronicsBom\Models\AlternateItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Services\AlternateService;
use ElectronicsBom\Services\BomValidationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AlternatePanel extends Component
{
    public int $projectId;

    public ?int $materialId = null;

    public string $level = AlternateItem::FULL;

    public string $limitationNote = '';

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
    }

    public function add(): void
    {
        $this->validate([
            'materialId' => ['required', 'integer', Rule::exists((new Material())->getTable(), 'id')],
            'level' => 'in:full,limited',
        ]);

        $materialId = (int) $this->materialId;
        $alternate = new AlternateItem([
            'material_id' => $materialId,
            'level' => $this->level,
            'limitation_note' => $this->level === AlternateItem::LIMITED ? $this->limitationNote : null,
            'reviewer_id' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        app(AlternateService::class)->assertValid($alternate);

        $group = AlternateGroup::firstOrCreate(['material_id' => $materialId]);
        $group->items()->create($alternate->getAttributes());

        app(BomValidationService::class)->markStale(BomProject::findOrFail($this->projectId));
        $this->reset(['level', 'limitationNote']);
        session()->flash('ebom.message', '替代料已添加');
    }

    public function render()
    {
        $project = BomProject::with('items.material')->findOrFail($this->projectId);

        return view('electronics-bom::livewire.parts.alternate-panel', [
            'materials' => $project->items->pluck('material')->filter()->unique('id'),
        ]);
    }
}
