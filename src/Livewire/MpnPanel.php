<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Manufacturer;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialMpn;
use ElectronicsBom\Services\BomValidationService;
use Illuminate\Validation\Rule;
use ElectronicsBom\Support\AuthorizesBomActions;
use Livewire\Component;

class MpnPanel extends Component
{
    use AuthorizesBomActions;

    public int $projectId;

    public ?int $materialId = null;

    public ?int $manufacturerId = null;

    public string $mpn = '';

    public string $newManufacturerName = '';

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
    }

    public function createManufacturer(): void
    {
        $this->authorizeBom();
        $this->validate(['newManufacturerName' => 'required|string|max:120'], [], ['newManufacturerName' => '制造商名称']);

        Manufacturer::firstOrCreate(['name' => trim($this->newManufacturerName)]);
        $this->reset('newManufacturerName');
        session()->flash('ebom.message', '制造商已创建，请在下拉中选择');
    }

    public function add(): void
    {
        $this->authorizeBom();
        $this->mpn = trim($this->mpn);

        $this->validate([
            'materialId' => ['required', 'integer', Rule::exists((new Material())->getTable(), 'id')],
            'manufacturerId' => ['nullable', 'integer', Rule::exists((new Manufacturer())->getTable(), 'id')],
            'mpn' => 'required|string|max:120',
        ], [], [
            'materialId' => '物料',
            'manufacturerId' => '制造商',
            'mpn' => 'MPN',
        ]);

        MaterialMpn::updateOrCreate(
            ['material_id' => (int) $this->materialId, 'mpn' => trim($this->mpn)],
            ['manufacturer_id' => $this->manufacturerId ?: null]
        );

        app(BomValidationService::class)->markStale(BomProject::findOrFail($this->projectId));

        $this->reset('mpn');
        session()->flash('ebom.message', 'MPN 已保存');
    }

    public function remove(int $mpnId): void
    {
        $this->authorizeBom();
        MaterialMpn::whereKey($mpnId)->delete();
        app(BomValidationService::class)->markStale(BomProject::findOrFail($this->projectId));
        session()->flash('ebom.message', 'MPN 已移除');
    }

    public function render()
    {
        $project = BomProject::with('items.material')->findOrFail($this->projectId);

        $mpns = $this->materialId
            ? MaterialMpn::with('manufacturer')
                ->where('material_id', $this->materialId)
                ->orderBy('mpn')
                ->get()
            : collect();

        return view('electronics-bom::livewire.parts.mpn-panel', [
            'materials' => $project->items->pluck('material')->filter()->unique('id')->sortBy('part_number')->values(),
            'manufacturers' => Manufacturer::orderBy('name')->get(),
            'mpns' => $mpns,
        ])->layout('electronics-bom::layouts.app', ['title' => 'MPN 与制造商']);
    }
}
