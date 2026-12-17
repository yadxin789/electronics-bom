<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\AlternateGroup;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Models\Document;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Models\Material;
use Illuminate\Support\Collection;

/**
 * 导出中心（T604）：8 种模板，统一产出「表头 + 行」，由界面选列、选范围、选格式。
 */
class ExportCenterService
{
    /** 模板定义：key => [名称, 作用域 project|global, 列 key => 列名]。 */
    public const TEMPLATES = [
        'bom_full' => [
            'label' => 'BOM 全量清单',
            'scope' => 'project',
            'columns' => [
                'level' => '层级',
                'line_no' => '行号',
                'designators' => '位号',
                'part_number' => '料号',
                'name' => '物料名称',
                'category' => '材料分类',
                'quantity' => '单台用量',
                'unit' => '单位',
                'attrition' => '损耗率%',
                'assembly_method' => '装配方式',
                'supplier' => '供应商',
                'supplier_part' => '供应商料号',
                'unit_price' => '单价',
                'amount' => '金额',
                'is_critical' => '关键件',
                'notes' => '备注',
            ],
        ],
        'bom_cost' => [
            'label' => 'BOM 成本分析',
            'scope' => 'project',
            'columns' => [
                'level' => '层级',
                'part_number' => '料号',
                'name' => '物料名称',
                'quantity' => '单台用量',
                'unit' => '单位',
                'unit_price' => '单价',
                'amount' => '行金额',
                'share' => '占材料成本%',
                'supplier' => '供应商',
            ],
        ],
        'purchase' => [
            'label' => '采购需求（按供应商）',
            'scope' => 'project',
            'columns' => [
                'supplier' => '供应商',
                'supplier_code' => '供应商编码',
                'part_number' => '料号',
                'name' => '物料名称',
                'qty_per_unit' => '单台用量',
                'demand_qty' => '需求量',
                'unit' => '单位',
                'moq' => 'MOQ',
                'unit_price' => '参考单价',
                'amount' => '预计金额',
            ],
        ],
        'materials' => [
            'label' => '物料主数据',
            'scope' => 'global',
            'columns' => [
                'part_number' => '料号',
                'name' => '名称',
                'category' => '材料分类',
                'brand' => '品牌',
                'spec' => '规格',
                'unit' => '单位',
                'lifecycle' => '生命周期',
                'supplier' => '默认供应商',
                'barcode' => '厂商条码',
                'mpn' => '制造商料号',
                'created_at' => '创建时间',
            ],
        ],
        'documents' => [
            'label' => '文档清单',
            'scope' => 'global',
            'columns' => [
                'code' => '文档编码',
                'title' => '标题',
                'type' => '类型',
                'level' => '密级',
                'status' => '状态',
                'version' => '当前版本',
                'owner' => '负责人',
                'updated_at' => '更新时间',
            ],
        ],
        'ecn' => [
            'label' => '变更台账（ECN）',
            'scope' => 'global',
            'columns' => [
                'id' => 'ECN',
                'project' => '工程',
                'type' => '类型',
                'content' => '变更内容',
                'reason' => '原因',
                'status' => '状态',
                'affected_version' => '影响版本',
                'approver' => '审批人',
                'created_at' => '创建时间',
            ],
        ],
        'barcodes' => [
            'label' => '条码清单',
            'scope' => 'global',
            'columns' => [
                'part_number' => '料号',
                'name' => '名称',
                'barcode' => '条码',
                'barcode_type' => '条码类型',
                'is_primary' => '主码',
                'created_at' => '录入时间',
            ],
        ],
        'alternates' => [
            'label' => '替代料关系',
            'scope' => 'project',
            'columns' => [
                'designators' => '位号',
                'primary' => '主物料',
                'alternate' => '替代物料',
                'level' => '替代级别',
                'priority' => '优先级',
                'note' => '限制说明',
            ],
        ],
        'snapshots' => [
            'label' => '版本快照清单',
            'scope' => 'global',
            'columns' => [
                'project' => '工程',
                'version' => '版本',
                'items' => '条目数',
                'checksum' => '校验和',
                'created_at' => '生成时间',
            ],
        ],
    ];

    public function columnsFor(string $template): array
    {
        return self::TEMPLATES[$template]['columns'] ?? [];
    }

    /**
     * @param  array<int,string>  $selectedColumns  为空则全部列
     * @return array{title:string,headers:array<int,string>,rows:array<int,array<int,mixed>>}
     */
    public function build(string $template, ?int $projectId = null, array $selectedColumns = [], float $targetQty = 1.0, int $limit = 20000): array
    {
        $definition = self::TEMPLATES[$template] ?? self::TEMPLATES['bom_full'];
        $allColumns = $definition['columns'];
        $keys = $selectedColumns === []
            ? array_keys($allColumns)
            : array_values(array_intersect(array_keys($allColumns), $selectedColumns));

        if ($keys === []) {
            $keys = array_keys($allColumns);
        }

        $project = null;
        if ($definition['scope'] === 'project') {
            $project = BomProject::query()->find($projectId);

            if (! $project) {
                return ['title' => $definition['label'], 'headers' => [], 'rows' => []];
            }
        }

        $raw = match ($template) {
            'bom_full' => $this->bomRows($project, $targetQty, $limit),
            'bom_cost' => $this->costRows($project, $targetQty, $limit),
            'purchase' => $this->purchaseRows($project, $targetQty, $limit),
            'materials' => $this->materialRows($limit),
            'documents' => $this->documentRows($limit),
            'ecn' => $this->ecnRows($limit),
            'barcodes' => $this->barcodeRows($limit),
            'alternates' => $this->alternateRows($project, $limit),
            'snapshots' => $this->snapshotRows($limit),
            default => [],
        };

        $rows = array_map(fn (array $row): array => array_map(fn (string $key) => $row[$key] ?? '', $keys), $raw);

        return [
            'title' => $definition['label'].($project ? ' - '.$project->name : ''),
            'headers' => array_map(fn (string $key): string => $allColumns[$key], $keys),
            'rows' => $rows,
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    protected function bomRows(BomProject $project, float $targetQty, int $limit): array
    {
        $items = $project->items()
            ->with(['material.category', 'material.brand', 'supplier', 'supplierPart'])
            ->orderBy('sort_order')->limit($limit)->get();

        return $items->map(function (BomItem $item) use ($targetQty): array {
            $price = $item->effectiveUnitPrice($targetQty);

            return [
                'level' => 'L'.((int) ($item->level ?: 1)),
                'line_no' => $item->line_no,
                'designators' => implode(',', (array) $item->designators),
                'part_number' => $item->material?->display_part_number,
                'name' => $item->material?->name,
                'category' => $item->material?->category?->name,
                'quantity' => (float) $item->quantity,
                'unit' => $item->unit,
                'attrition' => (float) $item->attrition,
                'assembly_method' => BomItem::ASSEMBLY_METHODS[$item->assembly_method] ?? $item->assembly_method,
                'supplier' => $item->supplier?->name ?? $item->material?->defaultSupplier?->name,
                'supplier_part' => $item->effectiveSupplierPart()?->part_number,
                'unit_price' => $price === null ? '缺价' : round($price, 4),
                'amount' => $price === null ? '缺价' : round($price * max(0.0001, (float) $item->quantity) * $targetQty, 4),
                'is_critical' => $item->is_critical ? '是' : '',
                'notes' => $item->notes,
            ];
        })->all();
    }

    protected function costRows(BomProject $project, float $targetQty, int $limit): array
    {
        $rows = $this->bomRows($project, $targetQty, $limit);
        $total = 0.0;

        foreach ($rows as $row) {
            if (is_numeric($row['amount'])) {
                $total += (float) $row['amount'];
            }
        }

        return array_map(function (array $row) use ($total): array {
            $row['share'] = ($total > 0 && is_numeric($row['amount']))
                ? round(((float) $row['amount']) / $total * 100, 2)
                : '';

            return $row;
        }, $rows);
    }

    protected function purchaseRows(BomProject $project, float $targetQty, int $limit): array
    {
        $items = $project->items()
            ->with(['material', 'supplier', 'material.defaultSupplier', 'material.supplierParts'])
            ->orderBy('sort_order')->limit($limit)->get();

        $grouped = [];

        foreach ($items as $item) {
            $material = $item->material;

            if (! $material) {
                continue;
            }

            $supplier = $item->supplier ?? $material->defaultSupplier;
            $key = ($supplier?->id ?? 0).'|'.$material->id;
            $demand = (float) $item->requiredQuantity($targetQty);
            $price = $item->effectiveUnitPrice($targetQty);

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'supplier' => $supplier?->name ?? '未指定供应商',
                    'supplier_code' => $supplier?->code,
                    'part_number' => $material->display_part_number,
                    'name' => $material->name,
                    'qty_per_unit' => (float) $item->quantity,
                    'demand_qty' => 0.0,
                    'unit' => $item->unit,
                    'moq' => $material->moq !== null ? (float) $material->moq : '',
                    'unit_price' => $price === null ? '缺价' : round($price, 4),
                    'amount' => 0.0,
                ];
            }

            $grouped[$key]['demand_qty'] += $demand;

            if ($price !== null) {
                $grouped[$key]['amount'] += $price * $demand;
            }
        }

        return array_values(array_map(function (array $row): array {
            $row['demand_qty'] = round($row['demand_qty'], 4);
            $row['amount'] = $row['amount'] > 0 ? round($row['amount'], 4) : '';

            return $row;
        }, $grouped));
    }

    protected function materialRows(int $limit): array
    {
        return Material::query()
            ->with(['category', 'brand', 'defaultSupplier', 'primaryBarcode'])
            ->orderBy('part_number')->limit($limit)->get()
            ->map(fn (Material $material): array => [
                'part_number' => $material->display_part_number,
                'name' => $material->name,
                'category' => $material->category?->name,
                'brand' => $material->brand?->name,
                'spec' => $material->description,
                'unit' => $material->unit,
                'lifecycle' => $material->lifecycle,
                'supplier' => $material->defaultSupplier?->name,
                'barcode' => $material->primaryBarcode?->value,
                'mpn' => $material->mpn,
                'created_at' => $material->created_at?->format('Y-m-d H:i'),
            ])->all();
    }

    protected function documentRows(int $limit): array
    {
        return Document::query()->with(['versions'])->orderByDesc('id')->limit($limit)->get()
            ->map(fn (Document $document): array => [
                'code' => $document->code,
                'title' => $document->title,
                'type' => Document::TYPES[$document->type] ?? $document->type,
                'level' => Document::LEVELS[$document->level] ?? $document->level,
                'status' => Document::STATUSES[$document->status] ?? $document->status,
                'version' => $document->versions->first()?->version,
                'owner' => $document->owner_id,
                'updated_at' => $document->updated_at?->format('Y-m-d H:i'),
            ])->all();
    }

    protected function ecnRows(int $limit): array
    {
        return EcnRecord::query()->with('project')->orderByDesc('id')->limit($limit)->get()
            ->map(fn (EcnRecord $ecn): array => [
                'id' => 'ECN-'.$ecn->id,
                'project' => $ecn->project?->name,
                'type' => $ecn->change_type,
                'content' => $ecn->content,
                'reason' => $ecn->reason,
                'status' => $ecn->status,
                'affected_version' => $ecn->affected_version,
                'approver' => $ecn->approver_id,
                'created_at' => $ecn->created_at?->format('Y-m-d H:i'),
            ])->all();
    }

    protected function barcodeRows(int $limit): array
    {
        $rows = [];

        Material::query()->with(['barcodes'])->orderBy('part_number')->limit($limit)->get()
            ->each(function (Material $material) use (&$rows): void {
                foreach ($material->barcodes as $barcode) {
                    $rows[] = [
                        'part_number' => $material->display_part_number,
                        'name' => $material->name,
                        'barcode' => $barcode->value,
                        'barcode_type' => $barcode->type,
                        'is_primary' => $barcode->is_primary ? '是' : '',
                        'created_at' => $barcode->created_at?->format('Y-m-d H:i'),
                    ];
                }
            });

        return $rows;
    }

    protected function alternateRows(BomProject $project, int $limit): array
    {
        $rows = [];

        $groups = AlternateGroup::query()
            ->with(['material', 'items.material'])
            ->whereIn('material_id', $project->items()->select('material_id'))
            ->limit($limit)->get();

        // 组不直接挂 BOM 行，按主物料反查该工程用到它的位号
        $designators = $project->items()
            ->whereIn('material_id', $groups->pluck('material_id')->all())
            ->get(['material_id', 'designators'])
            ->groupBy('material_id');

        foreach ($groups as $group) {
            $items = $group->items instanceof Collection ? $group->items : collect();
            $designatorText = $designators->get($group->material_id, collect())
                ->flatMap(fn (BomItem $row): array => (array) $row->designators)
                ->unique()->implode(',');

            foreach ($items as $item) {
                $rows[] = [
                    'designators' => $designatorText,
                    'primary' => $group->material?->display_part_number,
                    'alternate' => $item->material?->display_part_number,
                    'level' => $item->level,
                    'priority' => $item->priority,
                    'note' => $item->limitation_note,
                ];
            }
        }

        return $rows;
    }

    protected function snapshotRows(int $limit): array
    {
        return BomSnapshot::query()->with('project')->orderByDesc('id')->limit($limit)->get()
            ->map(fn (BomSnapshot $snapshot): array => [
                'project' => $snapshot->project?->name,
                'version' => $snapshot->version,
                'items' => count((array) ($snapshot->meta['items'] ?? [])),
                'checksum' => substr((string) $snapshot->checksum, 0, 16),
                'created_at' => $snapshot->created_at?->format('Y-m-d H:i'),
            ])->all();
    }
}