<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Support\BomCategorySchema;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * BOM 行结构服务：行号/层级重排、批量保存、增删移层、校验与汇总。
 *
 * 行的物理顺序由 parent_id + sort_order 决定，line_no/level/path 全部由 renumber() 派生，
 * 保证"表格里看到的顺序"永远等于结构顺序，不会出现行号断档或层级错乱。
 */
class BomRowsService
{
    public const EDITABLE_FIELDS = [
        'category',
        'value',
        'footprint',
        'spec',
        'datasheet',
        'device_type',
        'library_ref',
        'sheet_name',
        'side',
        'alt_mpn',
        'supplier2',
        'spn2',
        'source_tool',
        'mount_type',
        'quantity',
        'unit',
        'attrition',
        'setup_quantity',
        'rounding_multiple',
        'notes',
        'unit_price',
        'supplier_id',
        'supplier_part_id',
        'assembly_method',
        'is_critical',
        'designators',
    ];

    /**
     * 重排行号、层级与路径；同时清理指向不存在父项的行。
     *
     * 六类子表各自独立编号：电子料 1..n、塑胶料 1..m ……，所以按 category 分组后
     * 分别遍历。父项落在别的子表时视为根行，避免跨表挂错。
     */
    public function renumber(BomProject $project): int
    {
        $items = BomItem::query()
            ->where('project_id', $project->getKey())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $touched = 0;

        foreach ($items->groupBy('category') as $category => $rows) {
            $known = $rows->pluck('id')->all();

            foreach ($rows as $item) {
                if ($item->parent_id && ! in_array((int) $item->parent_id, $known, true)) {
                    $item->withoutEvents(function () use ($item): void {
                        $item->parent_id = null;
                        $item->saveQuietly();
                    });
                }
            }

            $byParent = [];
            foreach ($rows as $item) {
                $byParent[$item->parent_id ?? 0][] = $item;
            }

            $line = 0;

            $walk = function (int $parentKey, int $level, string $parentPath) use (&$walk, &$line, &$touched, $byParent): void {
                foreach ($byParent[$parentKey] ?? [] as $item) {
                    $line++;
                    $path = $parentPath === '' ? (string) $item->getKey() : $parentPath.'/'.$item->getKey();

                    $dirty = (int) $item->line_no !== $line
                        || (int) $item->level !== $level
                        || (string) $item->path !== $path;

                    if ($dirty) {
                        $item->withoutEvents(function () use ($item, $line, $level, $path): void {
                            $item->line_no = $line;
                            $item->level = $level;
                            $item->path = $path;
                            $item->saveQuietly();
                        });
                        $touched++;
                    }

                    $walk((int) $item->getKey(), $level + 1, $path);
                }
            };

            $walk(0, 1, '');
        }

        return $touched;
    }

    /**
     * 新增一行（默认挂到根或指定父项），随后重排。
     *
     * $category 省略时按物料分类树自动归入六个子表之一。
     *
     * @param  array<string, mixed>  $attrs  子表专属字段（塑胶材料、五金料厚等）
     */
    public function addRow(
        BomProject $project,
        int $materialId,
        ?int $parentId = null,
        float $quantity = 1.0,
        ?string $designators = null,
        ?string $category = null,
        array $attrs = [],
    ): BomItem {
        $material = Material::query()->find($materialId);

        if (! $material) {
            throw new RuntimeException('物料不存在');
        }

        if ($parentId) {
            $parent = BomItem::query()
                ->where('project_id', $project->getKey())
                ->find($parentId);

            if (! $parent) {
                throw new RuntimeException('父项行不存在');
            }
        }

        $maxSort = (int) BomItem::query()
            ->where('project_id', $project->getKey())
            ->where('category', $category ?: BomCategorySchema::fromMaterial($material))
            ->where('parent_id', $parentId)
            ->max('sort_order');

        $resolved = $category ?: BomCategorySchema::fromMaterial($material);

        if (! BomCategorySchema::has($resolved)) {
            throw new RuntimeException('未知的 BOM 子表：'.$resolved);
        }

        $item = BomItem::create([
            'project_id' => $project->getKey(),
            'parent_id' => $parentId,
            'material_id' => $material->getKey(),
            'category' => $resolved,
            'quantity' => $quantity,
            'unit' => $material->unit ?: 'pcs',
            'sort_order' => $maxSort + 10,
            'designators' => $this->parseDesignators($designators),
            'attrs' => $this->cleanAttrs($resolved, $attrs),
        ]);

        $this->renumber($project);

        return $item->refresh();
    }

    /**
     * 批量保存：一次事务内校验 + 写入 + 重排。
     *
     * @param  array<int, array<string, mixed>>  $rows  itemId => 字段
     */
    public function saveBatch(BomProject $project, array $rows): int
    {
        if ($project->isReadOnly()) {
            throw new RuntimeException('工程已发布或归档，只读；如需修改请走变更单');
        }

        return DB::transaction(function () use ($project, $rows): int {
            $items = BomItem::query()
                ->where('project_id', $project->getKey())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $saved = 0;

            foreach ($rows as $itemId => $payload) {
                $item = $items->get((int) $itemId);

                if (! $item) {
                    throw new RuntimeException('第 '.$itemId.' 行不属于当前工程');
                }

                $clean = $this->cleanPayload($payload);

                if (array_key_exists('quantity', $clean) && (float) $clean['quantity'] <= 0) {
                    throw new RuntimeException('行 '.$item->line_no.'：用量必须大于 0');
                }

                if (array_key_exists('category', $clean) && ! BomCategorySchema::has((string) $clean['category'])) {
                    throw new RuntimeException('行 '.$item->line_no.'：未知的 BOM 子表 '.$clean['category']);
                }

                if (array_key_exists('attrition', $clean) && (float) $clean['attrition'] < 0) {
                    throw new RuntimeException('行 '.$item->line_no.'：损耗率不能为负');
                }

                if (array_key_exists('rounding_multiple', $clean) && (float) $clean['rounding_multiple'] <= 0) {
                    throw new RuntimeException('行 '.$item->line_no.'：取整倍数必须大于 0');
                }

                if (array_key_exists('unit_price', $clean) && $clean['unit_price'] !== null && (float) $clean['unit_price'] < 0) {
                    throw new RuntimeException('行 '.$item->line_no.'：单价不能为负');
                }

                if ($clean === []) {
                    continue;
                }

                $item->withoutEvents(function () use ($item, $clean): void {
                    $item->fill($clean);
                    $item->saveQuietly();
                });

                $saved++;
            }

            $this->renumber($project);

            return $saved;
        });
    }

    /**
     * 更新单元格（行内编辑入口）。
     *
     * 核心列直接写 bom_items；子表专属列（塑胶材料、五金料厚、包装材质…）以及
     * 物料字段的行级覆盖（名称/MPN 等）写入 attrs，不污染物料主数据。
     */
    public function updateCell(BomProject $project, int $itemId, string $field, mixed $value): BomItem
    {
        $item = BomItem::query()
            ->where('project_id', $project->getKey())
            ->findOrFail($itemId);

        if (! in_array($field, self::EDITABLE_FIELDS, true)) {
            $editable = BomCategorySchema::editableFields((string) $item->category);

            if (! isset($editable[$field])) {
                throw new RuntimeException('字段不可编辑：'.$field);
            }

            if (! $project->isReadOnly()) {
                if (($editable[$field]['source'] ?? '') === 'attr') {
                    $value = $this->castAttrValue($editable[$field], $value);
                }

                $attrs = $item->attrs ?? [];
                $attrs[$field] = $value;

                $item->withoutEvents(function () use ($item, $attrs): void {
                    $item->attrs = $attrs;
                    $item->saveQuietly();
                });
            }

            return $item->refresh();
        }

        $this->saveBatch($project, [$item->getKey() => [$field => $value]]);

        return $item->refresh();
    }

    public function deleteRows(BomProject $project, array $itemIds): int
    {
        if ($project->isReadOnly()) {
            throw new RuntimeException('工程已发布或归档，只读；如需修改请走变更单');
        }

        $ids = array_map('intval', $itemIds);

        return DB::transaction(function () use ($project, $ids): int {
            $items = BomItem::query()
                ->where('project_id', $project->getKey())
                ->whereIn('id', $ids)
                ->get();

            $deleted = 0;

            foreach ($items as $item) {
                // 子行一并删除，避免出现"孤儿树"
                BomItem::query()
                    ->where('project_id', $project->getKey())
                    ->where('path', 'like', $item->path.'/%')
                    ->delete();

                $item->delete();
                $deleted++;
            }

            $this->renumber($project);

            return $deleted;
        });
    }

    /**
     * 上移/下移（同父级内交换 sort_order）。
     */
    public function move(BomProject $project, int $itemId, int $direction): void
    {
        $item = BomItem::query()->where('project_id', $project->getKey())->findOrFail($itemId);

        $siblings = BomItem::query()
            ->where('project_id', $project->getKey())
            ->where('category', $item->category)
            ->where('parent_id', $item->parent_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->values();

        $index = $siblings->search(fn (BomItem $row): bool => $row->getKey() === $item->getKey());
        $target = $index + ($direction > 0 ? 1 : -1);

        if ($index === false || $target < 0 || $target >= $siblings->count()) {
            return;
        }

        $order = $siblings->all();
        [$order[$index], $order[$target]] = [$order[$target], $order[$index]];

        DB::transaction(function () use ($order): void {
            foreach ($order as $position => $row) {
                $row->withoutEvents(function () use ($row, $position): void {
                    $row->sort_order = ($position + 1) * 10;
                    $row->saveQuietly();
                });
            }
        });

        $this->renumber($project);
    }

    /**
     * 降级（变成上一行的子件）。
     */
    public function indent(BomProject $project, int $itemId): void
    {
        $item = BomItem::query()->where('project_id', $project->getKey())->findOrFail($itemId);

        $previous = BomItem::query()
            ->where('project_id', $project->getKey())
            ->where('category', $item->category)
            ->where('line_no', '<', $item->line_no)
            ->orderByDesc('line_no')
            ->first();

        if (! $previous || (int) $previous->level < (int) $item->level) {
            return;
        }

        if ($this->isDescendant($project, $previous->getKey(), $item->getKey())) {
            throw new RuntimeException('不能把行挂到自己的子件下');
        }

        $item->parent_id = $previous->getKey();
        $item->sort_order = ((int) BomItem::query()
            ->where('project_id', $project->getKey())
            ->where('parent_id', $previous->getKey())
            ->max('sort_order')) + 10;
        $item->save();

        $this->renumber($project);
    }

    /**
     * 升级（挂到上一行的父级）。
     */
    public function outdent(BomProject $project, int $itemId): void
    {
        $item = BomItem::query()->where('project_id', $project->getKey())->findOrFail($itemId);

        if (! $item->parent_id) {
            return;
        }

        $parent = BomItem::query()->find($item->parent_id);

        $item->parent_id = $parent?->parent_id;
        $item->sort_order = ((int) BomItem::query()
            ->where('project_id', $project->getKey())
            ->where('parent_id', $item->parent_id)
            ->max('sort_order')) + 10;

        $item->saveQuietly();
        $this->renumber($project);
    }

    /**
     * 环检测：$candidateParent 是否是 $itemId 的子孙。
     */
    public function isDescendant(BomProject $project, int $candidateParentId, int $itemId): bool
    {
        $current = BomItem::query()->where('project_id', $project->getKey())->find($candidateParentId);

        $guard = 0;

        while ($current && $guard < 100) {
            if ((int) $current->getKey() === $itemId) {
                return true;
            }

            $current = $current->parent_id
                ? BomItem::query()->where('project_id', $project->getKey())->find($current->parent_id)
                : null;
            $guard++;
        }

        return false;
    }

    /**
     * 校验：阻断项（不可发布）/ 警告项。
     *
     * @return array<int, array{level: string, code: string, message: string, item_id: ?int}>
     */
    public function issues(BomProject $project): array
    {
        $items = BomItem::query()
            ->where('project_id', $project->getKey())
            ->with(['material.category', 'material.brand', 'supplierPart'])
            ->orderBy('line_no')
            ->get();

        $issues = [];
        $designatorOwner = [];

        if ($items->isEmpty()) {
            $issues[] = ['level' => 'blocking', 'code' => 'empty', 'message' => 'BOM 还没有任何行，先添加物料', 'item_id' => null];
        }

        foreach ($items as $item) {
            $line = $item->line_no ?: '?';

            if (! $item->material) {
                $issues[] = ['level' => 'blocking', 'code' => 'missing_material', 'message' => "行 {$line}：物料不存在或已删除", 'item_id' => $item->getKey()];
                continue;
            }

            if ((float) $item->quantity <= 0) {
                $issues[] = ['level' => 'blocking', 'code' => 'quantity', 'message' => "行 {$line}：用量必须大于 0", 'item_id' => $item->getKey()];
            }

            if (in_array($item->material->lifecycle, [Material::OBSOLETE, Material::DISCONTINUED], true)) {
                $issues[] = ['level' => 'blocking', 'code' => 'lifecycle', 'message' => "行 {$line}：物料 {$item->material->display_part_number} 已停用/淘汰", 'item_id' => $item->getKey()];
            }

            foreach ($this->parseDesignators(is_array($item->designators) ? implode(',', $item->designators) : null) as $designator) {
                if (isset($designatorOwner[$designator])) {
                    $issues[] = ['level' => 'warning', 'code' => 'designator_duplicate', 'message' => "位号 {$designator} 在第 {$designatorOwner[$designator]} 行与第 {$line} 行重复", 'item_id' => $item->getKey()];
                } else {
                    $designatorOwner[$designator] = $line;
                }
            }

            if ($item->effectiveUnitPrice() === null) {
                $issues[] = ['level' => 'warning', 'code' => 'missing_price', 'message' => "行 {$line}：物料 {$item->material->display_part_number} 缺价，成本会偏低", 'item_id' => $item->getKey()];
            }
        }

        // 环检测
        $seen = [];

        foreach ($items as $item) {
            $path = [];
            $cursor = $item;
            $guard = 0;

            while ($cursor && $guard < 100) {
                if (isset($path[$cursor->getKey()])) {
                    $issues[] = ['level' => 'blocking', 'code' => 'cycle', 'message' => "行 {$item->line_no}：结构出现循环引用", 'item_id' => $item->getKey()];
                    break;
                }

                $path[$cursor->getKey()] = true;
                $cursor = $cursor->parent_id ? $items->firstWhere('id', $cursor->parent_id) : null;
                $guard++;
            }
        }

        return $issues;
    }

    /**
     * 汇总：行数、物料种数、分类分布、缺价行数、总成本。
     *
     * @return array<string, mixed>
     */
    public function summary(BomProject $project, float $targetQuantity = 1.0, bool $withAttrition = true): array
    {
        $items = BomItem::query()
            ->where('project_id', $project->getKey())
            ->with(['material.category', 'supplierPart'])
            ->orderBy('line_no')
            ->get();

        $byCategory = [];
        $missingPrice = 0;
        $total = 0.0;

        foreach ($items as $item) {
            // 按六个子表统计（电子料/塑胶料/…），比物料三级分类更贴近 BOM 视角
            $key = $item->categoryLabel();
            $byCategory[$key] = ($byCategory[$key] ?? 0) + 1;

            $amount = $item->amount($targetQuantity, $withAttrition);

            if ($amount === null) {
                $missingPrice++;
            } else {
                $total += $amount;
            }
        }

        return [
            'rows' => $items->count(),
            'materials' => $items->pluck('material_id')->filter()->unique()->count(),
            'by_category' => $byCategory,
            'missing_price' => $missingPrice,
            'total_cost' => round($total, 4),
        ];
    }

    /**
     * 成本明细（三种口径：基础用量 / 含损耗 / 含损耗+准备量）。
     *
     * @return array{lines: array<int, array<string, mixed>>, total: float, missing_price: int}
     */
    public function cost(BomProject $project, float $targetQuantity = 1.0, string $mode = 'with_attrition'): array
    {
        $withAttrition = $mode !== 'base';
        $withSetup = $mode === 'full';

        $items = BomItem::query()
            ->where('project_id', $project->getKey())
            ->with(['material.category', 'material.brand', 'supplierPart.supplier'])
            ->orderBy('line_no')
            ->get();

        $lines = [];
        $total = 0.0;
        $missing = 0;

        foreach ($items as $item) {
            $quantity = $item->requiredQuantity($targetQuantity, $withAttrition, $withSetup);
            $price = $item->effectiveUnitPrice($quantity);

            if ($price === null) {
                $missing++;
            } else {
                $total += $quantity * $price;
            }

            $lines[] = [
                'id' => $item->getKey(),
                'line_no' => $item->line_no,
                'level' => $item->level,
                'bom_category' => $item->categoryLabel(),
                'part_number' => $item->material?->display_part_number,
                'name' => $item->columnValue('name'),
                'category' => $item->material?->category?->name,
                'quantity' => $quantity,
                'unit' => $item->unit,
                'unit_price' => $price,
                'amount' => $price === null ? null : round($quantity * $price, 4),
                'supplier' => $item->supplierPart?->supplier?->name ?? $item->supplier?->name,
            ];
        }

        return ['lines' => $lines, 'total' => round($total, 4), 'missing_price' => $missing];
    }

    /**
     * 位号解析：R1,R2,R5-R9 → ['R1','R2','R5','R6','R7','R8','R9']。
     *
     * @return array<int, string>
     */
    public function parseDesignators(?string $input): array
    {
        $input = trim((string) $input);

        if ($input === '') {
            return [];
        }

        $result = [];

        foreach (preg_split('/[,，;；\s]+/u', $input) as $token) {
            $token = trim($token);

            if ($token === '') {
                continue;
            }

            if (preg_match('/^([A-Za-z]+)(\d+)\s*[-~]\s*(?:([A-Za-z]+))?(\d+)$/', $token, $m)) {
                $prefix = strtoupper($m[1]);
                $from = (int) $m[2];
                $to = (int) $m[4];

                if ($to >= $from && $to - $from <= 500) {
                    for ($i = $from; $i <= $to; $i++) {
                        $result[] = $prefix.$i;
                    }

                    continue;
                }
            }

            if (! preg_match('/^[A-Za-z0-9\-\/\.]+$/', $token)) {
                throw new RuntimeException('位号含非法字符：'.$token);
            }

            $result[] = strtoupper($token);
        }

        return array_values(array_unique($result));
    }

    /**
     * 子表专属字段入库前按配置的 type 归一化，只保留该子表定义的键。
     *
     * @param  array<string, mixed>  $attrs
     * @return array<string, mixed>
     */
    public function cleanAttrs(string $category, array $attrs): array
    {
        $clean = [];

        foreach (BomCategorySchema::fields($category) as $field) {
            $key = (string) $field['key'];

            if (($field['source'] ?? '') !== 'attr' || ! array_key_exists($key, $attrs)) {
                continue;
            }

            $clean[$key] = $this->castAttrValue($field, $attrs[$key]);
        }

        return $clean;
    }

    /**
     * 按字段类型转换：number→float、int→int、其余→去空白字符串。
     */
    protected function castAttrValue(array $field, mixed $value): mixed
    {
        $type = (string) ($field['type'] ?? 'text');

        if ($value === '' || $value === null) {
            return null;
        }

        return match ($type) {
            'number' => (float) $value,
            'int' => (int) $value,
            default => trim((string) $value),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function cleanPayload(array $payload): array
    {
        $clean = [];

        foreach ($payload as $key => $value) {
            if (! in_array($key, self::EDITABLE_FIELDS, true)) {
                continue;
            }

            if (in_array($key, ['supplier_id', 'supplier_part_id'], true) && ($value === '' || $value === null)) {
                $value = null;
            }

            if (in_array($key, ['unit_price', 'setup_quantity'], true) && $value === '') {
                $value = null;
            }

            if ($key === 'designators') {
                $value = is_array($value) ? $value : $this->parseDesignators((string) $value);
            }

            if ($key === 'is_critical') {
                $value = (bool) $value;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}