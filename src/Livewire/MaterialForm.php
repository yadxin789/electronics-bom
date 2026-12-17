<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\Brand;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Services\MaterialCodeService;
use ElectronicsBom\Services\MaterialService;
use Livewire\Component;
use RuntimeException;

class MaterialForm extends Component
{
    public ?int $materialId = null;

    public string $name = '';

    public string $category_id = '';

    public string $brand_id = '';

    public string $spec_text = '';

    public string $package = '';

    public string $unit = 'pcs';

    public string $lifecycle = 'production';

    public string $material_type = 'purchased';

    public string $part_number = '';

    public string $barcode = '';

    public string $barcode_type = 'code128';

    public string $notes = '';

    public string $rohs = 'unknown';

    public string $reach = 'unknown';

    public string $halogen = 'unknown';

    public bool $is_critical = false;

    public string $weight = '';

    public string $weight_unit = 'g';

    public string $moq = '';

    public string $lead_time_days = '';

    public string $codePreview = '';

    public function mount(?Material $material = null): void
    {
        if ($material && $material->exists) {
            $this->materialId = $material->id;
            $this->name = (string) $material->name;
            $this->category_id = (string) $material->category_id;
            $this->brand_id = (string) $material->brand_id;
            $this->spec_text = (string) $material->spec_text;
            $this->package = (string) $material->package;
            $this->unit = (string) ($material->unit ?: 'pcs');
            $this->lifecycle = (string) $material->lifecycle;
            $this->material_type = (string) ($material->material_type ?: 'purchased');
            $this->part_number = (string) $material->part_number;
            $this->notes = (string) $material->notes;
            $this->rohs = (string) ($material->rohs ?: 'unknown');
            $this->reach = (string) ($material->reach ?: 'unknown');
            $this->halogen = (string) ($material->halogen ?: 'unknown');
            $this->is_critical = (bool) $material->is_critical;
            $this->weight = $material->weight !== null ? (string) $material->weight : '';
            $this->weight_unit = (string) ($material->weight_unit ?: 'g');
            $this->moq = $material->moq !== null ? (string) $material->moq : '';
            $this->lead_time_days = $material->lead_time_days !== null ? (string) $material->lead_time_days : '';
        }
    }

    public function updatedCategoryId(): void
    {
        $this->refreshPreview();
    }

    public function previewCode(): void
    {
        $this->refreshPreview();
    }

    protected function refreshPreview(): void
    {
        $this->codePreview = '';

        if (! $this->category_id) {
            return;
        }

        $category = MaterialCategory::query()->find($this->category_id);

        if (! $category || ! $category->isValidForMaterial()) {
            return;
        }

        try {
            $this->codePreview = app(MaterialCodeService::class)->preview($category, 1)[0] ?? '';
        } catch (RuntimeException $e) {
            $this->addError('category_id', $e->getMessage());
        }
    }

    public function save()
    {
        $data = $this->validate([
            'name' => 'required|string|max:60',
            'category_id' => 'required|integer',
            'brand_id' => 'nullable|integer',
            'spec_text' => 'nullable|string|max:255',
            'package' => 'nullable|string|max:40',
            'unit' => 'required|string|max:20',
            'lifecycle' => 'required|in:sample,production,obsolete,discontinued',
            'material_type' => 'required|in:purchased,manufactured,outsourced,virtual',
            'part_number' => 'nullable|string|max:20',
            'barcode' => 'nullable|string|max:128',
            'weight' => 'nullable|numeric|min:0',
            'moq' => 'nullable|numeric|min:0',
            'lead_time_days' => 'nullable|integer|min:0|max:3650',
        ]);

        $payload = [
            'name' => $data['name'],
            'category_id' => (int) $data['category_id'],
            'brand_id' => $this->brand_id !== '' ? (int) $this->brand_id : null,
            'spec_text' => $this->spec_text,
            'package' => $this->package,
            'unit' => $this->unit,
            'lifecycle' => $this->lifecycle,
            'material_type' => $this->material_type,
            'notes' => $this->notes,
            'rohs' => $this->rohs,
            'reach' => $this->reach,
            'halogen' => $this->halogen,
            'is_critical' => $this->is_critical,
            'weight' => $this->weight !== '' ? $this->weight : null,
            'weight_unit' => $this->weight_unit !== '' ? $this->weight_unit : 'g',
            'moq' => $this->moq !== '' ? $this->moq : null,
            'lead_time_days' => $this->lead_time_days !== '' ? (int) $this->lead_time_days : null,
            'barcode' => $this->barcode !== '' ? $this->barcode : null,
            'barcode_type' => $this->barcode_type,
        ];

        if (! $this->materialId) {
            $payload['part_number'] = $this->part_number !== '' ? $this->part_number : null;
        }

        try {
            /** @var MaterialService $service */
            $service = app(MaterialService::class);

            if ($this->materialId) {
                $material = Material::query()->findOrFail($this->materialId);
                $service->update($material, $payload);
            } else {
                $material = $service->create($payload);
            }
        } catch (RuntimeException $e) {
            $this->addError('form', $e->getMessage());

            return null;
        }

        return redirect()->route('ebom.materials.show', ['material' => $material->id]);
    }

    public function render()
    {
        $categories = MaterialCategory::roots()->with('children.children')->get();

        return view('electronics-bom::livewire.materials.form', [
            'categories' => $categories,
            'brands' => Brand::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'isEdit' => $this->materialId !== null,
        ])->layout('electronics-bom::layouts.app', ['title' => $this->materialId ? '编辑物料' : '新建物料']);
    }
}