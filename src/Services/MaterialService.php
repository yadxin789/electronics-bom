<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\Brand;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialBarcode;
use ElectronicsBom\Models\MaterialCategory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use RuntimeException;

class MaterialService
{
    public const FIELDS = [
        'part_number',
        'code_locked',
        'name',
        'category_id',
        'category_key',
        'brand_id',
        'spec_text',
        'package',
        'unit',
        'lifecycle',
        'material_type',
        'notes',
        'rohs',
        'reach',
        'halogen',
        'is_critical',
        'weight',
        'weight_unit',
        'moq',
        'lead_time_days',
        'default_supplier_id',
        'default_supplier_part_id',
        'external_id',
        'parameters',
        'image_path',
        'source_system',
    ];

    public function __construct(protected MaterialCodeService $codes) {}

    public function create(array $data): Material
    {
        $data = $this->normalize($data);

        if (blank($data['name'] ?? null)) {
            throw new RuntimeException('物料名称不能为空');
        }

        if (blank($data['category_id'] ?? null)) {
            throw new RuntimeException('请选择物料分类');
        }

        /** @var MaterialCategory $category */
        $category = MaterialCategory::query()->findOrFail($data['category_id']);

        if (! $category->isValidForMaterial()) {
            throw new RuntimeException('物料必须挂在二级（中类）或三级（小类）分类下');
        }

        if (blank($data['part_number'] ?? null)) {
            $data['part_number'] = $this->codes->allocate($category);
            $data['code_locked'] = true;
        } else {
            $data['part_number'] = strtoupper((string) $data['part_number']);
            $check = $this->codes->validate($data['part_number']);

            if (! $check['ok']) {
                throw new RuntimeException(implode('；', $check['errors']));
            }

            $data['code_locked'] = true;
        }

        $data['category_key'] = $category->codeSegments()[0];
        $data['unit'] = $data['unit'] ?? 'pcs';
        $data['lifecycle'] = $data['lifecycle'] ?? Material::PRODUCTION;
        $data['material_type'] = $data['material_type'] ?? 'purchased';

        $material = Material::create(Arr::only($data, self::FIELDS));

        if (filled($data['barcode'] ?? null)) {
            $this->addBarcode($material, [
                'value' => (string) $data['barcode'],
                'type' => (string) ($data['barcode_type'] ?? 'code128'),
                'source' => 'manufacturer',
                'is_primary' => true,
            ]);
        }

        $this->refreshSearchText($material);

        return $material->refresh();
    }

    public function update(Material $material, array $data): Material
    {
        $data = $this->normalize($data);

        if (array_key_exists('part_number', $data) && $data['part_number'] !== $material->part_number) {
            if ($material->code_locked) {
                throw new RuntimeException('料号已锁定，不能修改；如需变更请作废旧料后新建');
            }

            $code = strtoupper((string) $data['part_number']);

            if (! preg_match('/^[A-Z]{2}\d{10}$/', $code)) {
                throw new RuntimeException('料号格式不正确');
            }

            if (Material::query()->where('part_number', $code)->whereKeyNot($material->getKey())->exists()) {
                throw new RuntimeException('料号已存在');
            }

            $data['part_number'] = $code;
        }

        if (array_key_exists('category_id', $data) && $data['category_id']) {
            $category = MaterialCategory::query()->findOrFail($data['category_id']);
            $data['category_key'] = $category->codeSegments()[0];
        }

        $material->fill(Arr::only($data, self::FIELDS));
        $material->save();

        $this->refreshSearchText($material);

        return $material->refresh();
    }

    public function addBarcode(Material $material, array $data): MaterialBarcode
    {
        $barcode = new MaterialBarcode();
        $barcode->material_id = $material->getKey();
        $barcode->value = trim((string) ($data['value'] ?? ''));
        $barcode->type = $data['type'] ?? 'code128';
        $barcode->source = $data['source'] ?? 'manufacturer';
        $barcode->is_primary = (bool) ($data['is_primary'] ?? false);

        try {
            $barcode->save();
        } catch (QueryException $e) {
            throw new RuntimeException('条码已被其他物料占用：'.$barcode->value, 0, $e);
        }

        $this->refreshSearchText($material);

        return $barcode;
    }

    /**
     * 相似物料提示（不阻断保存）。
     *
     * @return array<int, Material>
     */
    public function similar(string $name, ?string $package = null, ?int $excludeId = null, int $limit = 5)
    {
        $name = trim($name);

        if ($name === '') {
            return [];
        }

        $keyword = mb_substr($name, 0, 6);

        return Material::query()
            ->where('name', 'like', $keyword.'%')
            ->when($package, fn ($q) => $q->where('package', $package))
            ->when($excludeId, fn ($q) => $q->whereKeyNot($excludeId))
            ->orderBy('part_number')
            ->limit($limit)
            ->get();
    }

    public function refreshSearchText(Material $material): void
    {
        $material->loadMissing(['brand', 'barcodes', 'supplierParts', 'mpns', 'category']);

        $parts = [
            $material->part_number,
            $material->name,
            $material->spec_text,
            $material->package,
            $material->category?->fullName(),
            $material->brand?->name,
        ];

        foreach ($material->barcodes as $barcode) {
            $parts[] = $barcode->value;
        }

        foreach ($material->supplierParts as $supplierPart) {
            $parts[] = $supplierPart->spn;
        }

        foreach ($material->mpns as $mpn) {
            $parts[] = $mpn->mpn;
        }

        $text = trim(preg_replace('/\s+/u', ' ', implode(' ', array_filter($parts, fn ($v) => filled($v)))));

        Material::query()->whereKey($material->getKey())->update(['search_text' => mb_substr($text, 0, 480)]);
    }

    protected function normalize(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = trim($value);
            }
        }

        foreach (['brand_id', 'default_supplier_id', 'default_supplier_part_id', 'moq', 'weight', 'lead_time_days'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] === '') {
                $data[$key] = null;
            }
        }

        if (array_key_exists('brand_id', $data) && $data['brand_id'] === null) {
            $data['brand_id'] = null;
        }

        return $data;
    }
}