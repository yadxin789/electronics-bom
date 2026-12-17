<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\MaterialCategory;
use Livewire\Component;
use RuntimeException;

class CategoryManager extends Component
{
    public string $code = '';

    public string $name = '';

    public string $parentId = '';

    public int $sortOrder = 0;

    public ?int $editingId = null;

    public string $message = '';

    public function edit(int $id): void
    {
        $category = MaterialCategory::query()->findOrFail($id);
        $this->editingId = $category->id;
        $this->code = $category->code;
        $this->name = $category->name;
        $this->parentId = (string) $category->parent_id;
        $this->sortOrder = (int) $category->sort_order;
        $this->message = '';
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->code = '';
        $this->name = '';
        $this->parentId = '';
        $this->sortOrder = 0;
    }

    public function save(): void
    {
        $this->validate([
            'code' => ['required', 'string', 'max:8', 'regex:/^[A-Z0-9]{2,8}$/'],
            'name' => 'required|string|max:60',
        ], [
            'code.regex' => '分类编码只能是 2–8 位大写字母或数字',
        ]);

        try {
            $category = $this->editingId
                ? MaterialCategory::query()->findOrFail($this->editingId)
                : new MaterialCategory();

            $category->code = strtoupper($this->code);
            $category->name = $this->name;
            $category->parent_id = $this->parentId !== '' ? (int) $this->parentId : null;
            $category->sort_order = $this->sortOrder;
            $category->save();
        } catch (RuntimeException $e) {
            $this->addError('form', $e->getMessage());

            return;
        }

        $this->message = $this->editingId ? '分类已更新' : '分类已创建';
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        try {
            MaterialCategory::query()->findOrFail($id)->delete();
            $this->message = '分类已删除';
        } catch (RuntimeException $e) {
            $this->addError('form', $e->getMessage());
        }
    }

    public function render()
    {
        $counts = \ElectronicsBom\Models\Material::query()
            ->selectRaw('category_id, count(*) as total')
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        return view('electronics-bom::livewire.categories.index', [
            'roots' => MaterialCategory::roots()->with('children.children')->get(),
            'flat' => MaterialCategory::query()->orderBy('path')->get(),
            'counts' => $counts,
            'materialTotal' => \ElectronicsBom\Models\Material::query()->count(),
        ])->layout('electronics-bom::layouts.app', ['title' => '物料分类']);
    }
}