<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Dsl\FieldDescriptor;
use ElectronicsBom\Dsl\TemplateLoader;
use ElectronicsBom\Livewire\Concerns\HasDynamicFields;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Services\BomValidationService;
use Livewire\Attributes\On;
use Livewire\Component;

class ItemEditor extends Component
{
    use HasDynamicFields;

    public ?int $itemId = null;

    public function mount(?int $itemId = null): void
    {
        $this->itemId = $itemId;
        $item = $itemId ? BomItem::with('material')->find($itemId) : null;
        $key = $item?->material?->category_key;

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
        if (! $this->itemId) {
            return;
        }

        $item = BomItem::with('material')->findOrFail($this->itemId);
        $material = $item->material;

        if ($material) {
            $material->parameters = $this->fieldValues;
            $material->save();
        }

        app(BomValidationService::class)->markStale($item->project);
        session()->flash('ebom.message', '物料参数已保存，BOM 验证状态已失效');
    }

    public function render()
    {
        return view('electronics-bom::livewire.parts.item-editor', [
            'descriptors' => app(FieldDescriptor::class)->describeAll($this->fieldDefinitions),
        ]);
    }
}
