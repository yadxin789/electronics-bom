<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Support\BomCategorySchema;
use ElectronicsBom\Support\DemoBomCatalog;
use ElectronicsBom\Support\MaterialClassifier;
use RuntimeException;

/**
 * 把 DemoBomCatalog 写进某个工程：六类子表各取自己的字段落位，
 * 物料按分类自动取号，行按子表重新编号。可重复执行（默认跳过已存在的行）。
 */
class DemoBomSeeder
{
    /** @var array<string, MaterialCategory> */
    protected array $categories = [];

    /**
     * @return array{created: int, skipped: int, materials: int, categories: array<string, int>}
     */
    public function seed(BomProject $project, bool $reset = false): array
    {
        if ($project->isReadOnly()) {
            throw new RuntimeException('工程已发布或归档，只读；请先切回草稿再写演示数据。');
        }

        if ($reset) {
            BomItem::query()->where('project_id', $project->getKey())->delete();

            // 清掉上一轮演示建出来、现在没有任何 BOM 行引用的物料，避免重复堆料。
            Material::query()
                ->where('source_system', 'demo')
                ->whereNotIn('id', BomItem::query()->select('material_id')->whereNotNull('material_id'))
                ->delete();
        }

        $stats = ['created' => 0, 'skipped' => 0, 'materials' => 0, 'categories' => []];
        $designators = app(DesignatorService::class);

        foreach (DemoBomCatalog::all() as $category => $rows) {
            $stats['categories'][$category] = 0;

            foreach ($rows as $row) {
                $name = (string) $row['name'];
                $designatorList = isset($row['designators'])
                    ? $designators->normalize((string) $row['designators'])
                    : [];

                if ($this->alreadyExists($project, $category, $name, $designatorList)) {
                    $stats['skipped']++;

                    continue;
                }

                $meta = $category === BomItem::CATEGORY_ELECTRONIC
                    ? (DemoBomCatalog::electronicMeta()[$name] ?? null)
                    : null;

                $material = $this->material(
                    $category,
                    $name,
                    $row,
                    $stats,
                    $row['category_path'] ?? ($meta[0] ?? null) ?? MaterialClassifier::classify($category, [
                        $name,
                        (string) ($row['spec'] ?? ''),
                        (string) ($row['footprint'] ?? ''),
                        (string) ($row['mpn'] ?? ''),
                    ])
                );

                $payload = [
                    'project_id' => $project->getKey(),
                    'material_id' => $material->getKey(),
                    'category' => $category,
                    'quantity' => (float) ($row['quantity'] ?? 1),
                    'unit_price' => isset($row['unit_price']) ? (float) $row['unit_price'] : null,
                    'source_tool' => 'demo',
                ];

                if ($meta !== null) {
                    $payload['device_type'] = $meta[1];
                }

                if ($designatorList !== []) {
                    $payload['designators'] = $designatorList;
                }

                $attrs = [];

                foreach ($row as $key => $value) {
                    if (in_array($key, ['name', 'designators', 'quantity', 'unit_price'], true) || $value === null || $value === '') {
                        continue;
                    }

                    $field = BomCategorySchema::field($category, $key);

                    if ($field !== null && ($field['source'] ?? '') === 'material') {
                        // 制造商 / MPN / 供应商 / 供应商料号 在界面按物料主数据展示，
                        // 演示数据没有台账，与 EDA 导入一致落到 attrs，保证列里有值。
                        if (in_array($key, ['manufacturer', 'mpn', 'supplier', 'spn'], true)) {
                            $attrs[$key] = $value;
                        }

                        continue;
                    }

                    if ($field !== null && ($field['source'] ?? '') === 'attr') {
                        $attrs[$key] = $value;

                        continue;
                    }

                    if ($field !== null) {
                        $payload[$key] = $value;

                        continue;
                    }

                    $attrs[$key] = $value;
                }

                if ($category === BomItem::CATEGORY_ELECTRONIC && ! isset($payload['value'])) {
                    $payload['value'] = $name;
                }

                if ($attrs !== []) {
                    $payload['attrs'] = $attrs;
                }

                BomItem::create($payload);

                $stats['created']++;
                $stats['categories'][$category]++;
            }
        }

        app(BomRowsService::class)->renumber($project);

        return $stats;
    }

    /**
     * @param  array<int, string>  $designatorList
     */
    protected function alreadyExists(BomProject $project, string $category, string $name, array $designatorList): bool
    {
        $query = BomItem::query()
            ->where('project_id', $project->getKey())
            ->where('category', $category);

        if ($designatorList !== []) {
            $wanted = implode(',', $designatorList);

            return $query->get()->contains(
                static fn (BomItem $item): bool => implode(',', (array) $item->designators) === $wanted
            );
        }

        return $query->whereHas('material', static fn ($q) => $q->where('name', $name))->exists();
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $stats
     */
    protected function material(string $category, string $name, array $row, array &$stats, ?string $categoryPath = null): Material
    {
        $categoryModel = $this->category($category, $categoryPath);

        $material = Material::query()
            ->where('name', $name)
            ->where('category_id', $categoryModel->getKey())
            ->first();

        if ($material) {
            return $material;
        }

        $payload = [
            'name' => $name,
            'category_id' => $categoryModel->getKey(),
            'unit' => (string) ($row['unit'] ?? 'pcs'),
            'source_system' => 'demo',
        ];

        if (isset($row['spec'])) {
            $payload['spec_text'] = mb_substr((string) $row['spec'], 0, 250);
        }

        if (isset($row['footprint'])) {
            $payload['package'] = (string) $row['footprint'];
        }

        $material = app(MaterialService::class)->create($payload);
        $stats['materials']++;

        return $material;
    }

    protected function category(string $bomCategory, ?string $path = null): MaterialCategory
    {
        $key = $bomCategory.'@'.($path ?? '');

        if (isset($this->categories[$key])) {
            return $this->categories[$key];
        }

        $major = (string) (BomCategorySchema::majorCode($bomCategory) ?? 'EL');
        $configured = $path ?: (string) (BomCategorySchema::get($bomCategory)['material_category'] ?? '');

        $category = $configured !== ''
            ? MaterialCategory::query()->where('path', $configured)->first()
            : null;

        $category ??= MaterialCategory::query()
            ->where('path', 'like', $major.'/%/%')
            ->orderBy('path')
            ->first();

        if (! $category) {
            throw new RuntimeException("找不到 {$major} 的物料分类，请先执行 php artisan ebom:seed-categories");
        }

        return $this->categories[$key] = $category;
    }
}
