<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomSnapshot;
use Illuminate\Support\Collection;

/**
 * 版本对比（D13）：新增 / 删除 / 参数变更 / 替代切换 / 成本变化。
 */
class BomCompareService
{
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

            foreach (['material_id', 'designators', 'quantity', 'flags', 'notes'] as $field) {
                if (($old[$field] ?? null) !== ($item[$field] ?? null)) {
                    $changed[] = [
                        'item_id' => $id,
                        'designators' => $item['designators'] ?? [],
                        'field' => $field,
                        'from' => $old[$field] ?? null,
                        'to' => $item[$field] ?? null,
                    ];
                }
            }

            if (($old['unit_price_minor'] ?? null) !== ($item['unit_price_minor'] ?? null)) {
                $costChanged[] = [
                    'item_id' => $id,
                    'designators' => $item['designators'] ?? [],
                    'from' => $old['unit_price_minor'] ?? null,
                    'to' => $item['unit_price_minor'] ?? null,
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
}
