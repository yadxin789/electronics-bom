<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomTemplate;
use Livewire\Component;

class CategoryTree extends Component
{
    public string $categoryKey = '';

    public array $categories = [];

    public function mount(): void
    {
        $this->categories = BomTemplate::query()->pluck('name', 'category_key')->all();
    }

    public function updatedCategoryKey(string $value): void
    {
        $this->dispatch('ebom-category-changed', categoryKey: $value);
    }

    public function render()
    {
        return view('electronics-bom::livewire.parts.category-tree');
    }
}
