<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Models\Material;
use Illuminate\Support\Collection;

/**
 * 版本对比（D13）：新增 / 删除 / 参数变更 / 成本变化。
 */
class BomCompareService
{
    /** 参与“参数变更”比较的字段（值变了就算黄色行）。 */
    public const COMPARE_FIELDS = [
        'material_id',
        'designators',
        'quantity',
        'attrition',
        'unit_price',
        'supplier_id',
        'supplier_part_id',
        'assembly_method',
        'is_critical',
        'flags',
        'notes',
    ];

    /**
     * @return array{added: array, removed: array, changed: array, cost_changed: array}
     */
    public function compare(BomSnapshot $from, BomSnapshot $to): array
    {
        $before = collect($from->meta['items'] ?? [])->keyBy('id');
        $after = collect($to->meta['items'] ?? [])->keyBy('id');

        $added = $after->diffKeys($before)->values()->all();
        $removed = $before->diffKeys($after)->values()->all();

        $changed = [];
        $costChanged = [];

        foreach ($after as $id => $item) {
            $old = $before->get($id);

            if (! $old) {
                continue;
            }

            foreach (self::COMPARE_FIELDS as $field) {
                if (($old[$field] ?? null) !== ($item[$field] ?? null)) {
                    $changed[] = [
                        'item_id' => $id,
                        'designators' => $item['designators'] ?? [],
                        'field' => $field,
                        'from' => $old[$field] ?? null,
                        'to' => $item[$field] ?? null,
                        'item' => $item,
                    ];
                }
            }

            if (($old['unit_price_minor'] ?? null) !== ($item['unit_price_minor'] ?? null)) {
                $costChanged[] = [
                    'item_id' => $id,
                    'designators' => $item['designators'] ?? [],
                    'from' => $old['unit_price_minor'] ?? null,
                    'to' => $item['unit_price_minor'] ?? null,
                    'item' => $item,
                ];
            }
        }

        return [
            'added' => $added,
            'removed' => $removed,
            'changed' => $changed,
            'cost_changed' => $costChanged,
        ];
    }

    /**
     * 物料 ID → 显示名（料号 + 名称），一次查询避免逐行查库。
     *
     * @param  array<int,array<string,mixed>>  ...$itemGroups
     * @return array<int,string>
     */
    public function materialNames(array ...$itemGroups): array
    {
        $ids = [];

        foreach ($itemGroups as $items) {
            foreach ($items as $item) {
                $id = (int) ($item['material_id'] ?? $item['item']['material_id'] ?? 0);
                if ($id > 0) {
                    $ids[$id] = true;
                }
            }
        }

        if ($ids === []) {
            return [];
        }

        return Material::query()
            ->whereIn('id', array_keys($ids))
            ->get(['id', 'part_number', 'name'])
            ->mapWithKeys(fn (Material $material): array => [
                $material->id => trim($material->display_part_number.' '.$material->name),
            ])
            ->all();
    }
}