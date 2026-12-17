<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialCategory;
use Livewire\Component;
use Livewire\WithPagination;

class MaterialList extends Component
{
    use WithPagination;

    public string $keyword = '';

    public ?int $categoryId = null;

    public string $lifecycle = '';

    public string $brandId = '';

    public int $perPage = 20;

    /** 支持从工作台/外链带条件进入：?keyword=&lifecycle=&brand_id=。 */
    public function mount(): void
    {
        $this->keyword = trim((string) request('keyword', $this->keyword));
        $this->lifecycle = (string) request('lifecycle', $this->lifecycle);
        $this->brandId = (string) request('brand_id', $this->brandId);
        $this->categoryId = request('category_id') ? (int) request('category_id') : $this->categoryId;
    }

    public function updatedKeyword(): void
    {
        $this->resetPage();
    }

    public function updatedLifecycle(): void
    {
        $this->resetPage();
    }

    public function updatedBrandId(): void
    {
        $this->resetPage();
    }

    public function selectCategory(?int $id): void
    {
        $this->categoryId = $this->categoryId === $id ? null : $id;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->keyword = '';
        $this->categoryId = null;
        $this->lifecycle = '';
        $this->brandId = '';
        $this->resetPage();
    }

    public function render()
    {
        $query = Material::query()->with(['category', 'brand', 'primaryBarcode']);

        if ($this->categoryId) {
            $category = MaterialCategory::query()->find($this->categoryId);

            if ($category) {
                $query->whereHas('category', fn ($q) => $q->where('path', 'like', $category->path.'%'));
            }
        }

        if ($this->keyword !== '') {
            $keyword = trim($this->keyword);
            $query->where(function ($w) use ($keyword): void {
                $w->where('part_number', 'like', '%'.$keyword.'%')
                    ->orWhere('name', 'like', '%'.$keyword.'%')
                    ->orWhere('spec_text', 'like', '%'.$keyword.'%')
                    ->orWhere('package', 'like', '%'.$keyword.'%')
                    ->orWhere('search_text', 'like', '%'.$keyword.'%');
            });
        }

        if ($this->lifecycle !== '') {
            $query->where('lifecycle', $this->lifecycle);
        }

        if ($this->brandId !== '') {
            $query->where('brand_id', (int) $this->brandId);
        }

        $materials = $query->orderBy('part_number')->paginate($this->perPage);

        return view('electronics-bom::livewire.materials.index', [
            'materials' => $materials,
            'categories' => MaterialCategory::roots()->with('children.children')->get(),
            'brands' => \ElectronicsBom\Models\Brand::query()->orderBy('name')->get(['id', 'name']),
            'total' => Material::query()->count(),
            'productionCount' => Material::query()->where('lifecycle', Material::PRODUCTION)->count(),
            'obsoleteCount' => Material::query()->whereIn('lifecycle', [Material::OBSOLETE, Material::DISCONTINUED])->count(),
        ])->layout('electronics-bom::layouts.app', ['title' => '物料列表']);
    }
}