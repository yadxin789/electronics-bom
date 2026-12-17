<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Dsl\FieldDescriptor;
use ElectronicsBom\Dsl\TemplateLoader;
use ElectronicsBom\Livewire\Concerns\HasDynamicFields;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomHierarchyService;
use ElectronicsBom\Services\BomValidationService;
use Livewire\Attributes\On;
use ElectronicsBom\Support\AuthorizesBomActions;
use Livewire\Component;

class ItemEditor extends Component
{
    use AuthorizesBomActions;

    use HasDynamicFields;

    public ?int $itemId = null;

    public float $quantity = 1;

    public string $designators = '';

    public ?int $parentId = null;

    public function mount(?int $itemId = null): void
    {
        $this->itemId = $itemId;
        $item = $itemId ? BomItem::with('material')->find($itemId) : null;
        $key = $item?->material?->category_key;

        if ($item) {
            $this->quantity = (float) $item->quantity;
            $this->designators = implode(',', (array) $item->designators);
            $this->parentId = $item->parent_id ? (int) $item->parent_id : null;
        }

        if ($key) {
            $this->switchCategory($key, app(TemplateLoader::class)->fieldsFor($key));
            $this->fieldValues = array_merge($this->fieldValues, $item->material->parameters ?? []);
        }
    }

    #[On('ebom-item-selected')]
    public function selectItem(int $itemId): void
    {
        $this->mount($itemId);
    }

    #[On('ebom-category-changed')]
    public function changeCategory(string $categoryKey): void
    {
        $this->switchCategory($categoryKey, app(TemplateLoader::class)->fieldsFor($categoryKey));
    }

    public function save(): void
    {
        $this->authorizeBom();
        if (! $this->itemId) {
            return;
        }

        $item = BomItem::with('material', 'project')->findOrFail($this->itemId);

        if ($item->project?->status === BomProject::RELEASED) {
            session()->flash('ebom.error', '已发布版本的 BOM 为只读，请通过 ECN 变更生成新版本。');

            return;
        }

        $this->validate(['quantity' => 'numeric|min:0.0001'], [], ['quantity' => '数量']);

        if ($this->parentId !== null && app(BomHierarchyService::class)->wouldCycle((int) $item->id, (int) $this->parentId)) {
            session()->flash('ebom.error', '父项设置会形成环，已拒绝。');

            return;
        }

        $item->quantity = $this->quantity;
        $item->parent_id = $this->parentId ?: null;
        $item->save();

        $material = $item->material;

        if ($material) {
            $material->parameters = $this->fieldValues;
            $material->save();
        }

        app(BomValidationService::class)->markStale($item->project);
        session()->flash('ebom.message', '条目已保存，BOM 验证状态已失效');
    }

    public function render()
    {
        $item = $this->itemId ? BomItem::with('material')->find($this->itemId) : null;

        return view('electronics-bom::livewire.parts.item-editor', [
            'descriptors' => app(FieldDescriptor::class)->describeAll($this->fieldDefinitions),
            'item' => $item,
            'parents' => $item
                ? BomItem::with('material')->where('project_id', $item->project_id)->whereKeyNot($item->id)->get()
                : collect(),
        ]);
    }
}
