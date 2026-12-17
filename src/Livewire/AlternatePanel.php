<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\AlternateGroup;
use ElectronicsBom\Models\AlternateItem;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Services\BomValidationService;
use ElectronicsBom\Services\EcnService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use ElectronicsBom\Support\AuthorizesBomActions;
use Livewire\Component;

class AlternatePanel extends Component
{
    use AuthorizesBomActions;

    public int $projectId;

    /** 主物料（被替代的那一颗） */
    public ?int $mainMaterialId = null;

    /** 替代物料 */
    public ?int $materialId = null;

    public string $level = AlternateItem::FULL;

    public string $limitationNote = '';

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
    }

    public function add(): void
    {
        $this->authorizeBom();
        $this->validate([
            'mainMaterialId' => ['required', 'integer', Rule::exists((new Material())->getTable(), 'id')],
            'materialId' => ['required', 'integer', 'different:mainMaterialId', Rule::exists((new Material())->getTable(), 'id')],
            'level' => 'in:full,limited',
            'limitationNote' => 'required_if:level,limited|nullable|string|max:500',
        ], [], [
            'mainMaterialId' => '主物料',
            'materialId' => '替代物料',
            'limitationNote' => '限制备注',
        ]);

        $group = AlternateGroup::firstOrCreate(['material_id' => (int) $this->mainMaterialId]);

        $group->items()->updateOrCreate(
            ['material_id' => (int) $this->materialId],
            [
                'level' => $this->level,
                'limitation_note' => $this->level === AlternateItem::LIMITED ? $this->limitationNote : null,
                'reviewer_id' => Auth::id(),
                'reviewed_at' => now(),
            ]
        );

        app(BomValidationService::class)->markStale(BomProject::findOrFail($this->projectId));
        $this->reset(['materialId', 'level', 'limitationNote']);
        session()->flash('ebom.message', '替代料已添加');
    }

    public function switchTo(int $itemId): void
    {
        $this->authorizeBom();
        $alternate = AlternateItem::with('material')->findOrFail($itemId);
        $group = AlternateGroup::with('material')->findOrFail($alternate->group_id);

        $bomItem = BomItem::with('material')
            ->where('project_id', $this->projectId)
            ->where('material_id', $group->material_id)
            ->first();

        if (! $bomItem) {
            session()->flash('ebom.message', '该主物料不在当前 BOM 中，无法切换');
            return;
        }

        $project = BomProject::findOrFail($this->projectId);
        $from = $group->material?->part_number ?? ('#'.$group->material_id);
        $to = $alternate->material?->part_number ?? ('#'.$alternate->material_id);
        $designators = implode(',', (array) $bomItem->designators);

        $bomItem->material_id = $alternate->material_id;
        $bomItem->save();

        app(EcnService::class)->record(
            $project,
            'alternate_switch',
            "位号 {$designators}：{$from} 切换为 {$to}（替代级别 {$alternate->level}）",
            '替代料切换'
        );

        $hasQuote = \ElectronicsBom\Models\SupplierPart::where('material_id', $alternate->material_id)->exists()
            || \ElectronicsBom\Models\QuoteTier::where('material_id', $alternate->material_id)->exists();

        session()->flash(
            'ebom.message',
            "已切换 {$from} → {$to}，ECN 已生成".($hasQuote ? '' : '；替代料尚未维护 SPN/阶梯价，请在「阶梯报价」面板补录')
        );
    }

    public function remove(int $itemId): void
    {
        $this->authorizeBom();
        AlternateItem::whereKey($itemId)->delete();
        session()->flash('ebom.message', '替代料已移除');
    }

    public function render()
    {
        $project = BomProject::with('items.material')->findOrFail($this->projectId);
        $materialIds = $project->items->pluck('material_id')->filter()->unique();

        return view('electronics-bom::livewire.parts.alternate-panel', [
            'materials' => $project->items->pluck('material')->filter()->unique('id')->sortBy('part_number')->values(),
            'groups' => AlternateGroup::with(['material', 'items.material'])
                ->where(function ($query) use ($materialIds): void {
                    $query->whereIn('material_id', $materialIds)
                        ->orWhereHas('items', fn ($q) => $q->whereIn('material_id', $materialIds));
                })
                ->get(),
        ])->layout('electronics-bom::layouts.app', ['title' => '替代料']);
    }
}
