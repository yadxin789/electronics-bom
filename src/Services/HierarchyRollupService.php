<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;

/**
 * 层级成本/用量上卷（D04）：子件逐级汇总到父项与整机。
 */
class HierarchyRollupService
{
    public function __construct(
        protected CostCalculator $cost,
    ) {
    }

    /**
     * @return array{items: array<int, array>, total_minor: int, missing_count: int}
     */
    public function rollup(BomProject $project, float $targetQty): array
    {
        $items = $project->relationLoaded('items')
            ? $project->items->sortBy('sort_order')->keyBy('id')
            : $project->items()->orderBy('sort_order')->get()->keyBy('id');
        $effect = [];

        foreach ($items as $item) {
            $line = $this->cost->forItem($item, $targetQty);
            $effect[$item->id] = [
                'qty' => (float) $item->quantity,
                'cost_minor' => $line['line_cost_minor'] ?? 0,
                'missing_price' => $line['missing_price'],
                'below_moq' => $line['below_moq'],
            ];
        }

        $depth = [];

        foreach ($items as $item) {
            $cursor = $item;
            $seen = [];
            $level = 1;

            while ($cursor->parent_id !== null && isset($items[$cursor->parent_id]) && ! isset($seen[$cursor->id])) {
                $seen[$cursor->id] = true;
                $cursor = $items[$cursor->parent_id];
                $level++;
            }

            $depth[$item->id] = $level;
        }

        $ordered = $items->sortByDesc(fn (BomItem $item): int => $depth[$item->id]);

        foreach ($ordered as $item) {
            if ($item->parent_id === null || ! isset($effect[$item->parent_id])) {
                continue;
            }

            $parent = &$effect[$item->parent_id];
            $child = $effect[$item->id];
            $parent['qty'] += $child['qty'];
            $parent['cost_minor'] += $child['cost_minor'];
            $parent['missing_price'] = $parent['missing_price'] || $child['missing_price'];
            unset($parent);
        }

        $roots = $items->filter(fn (BomItem $item): bool => $item->parent_id === null);
        $totalMinor = 0;
        $missingCount = 0;

        foreach ($roots as $root) {
            $totalMinor += $effect[$root->id]['cost_minor'];
            if ($effect[$root->id]['missing_price']) {
                $missingCount++;
            }
        }

        return [
            'items' => $effect,
            'total_minor' => $totalMinor,
            'missing_count' => $missingCount,
        ];
    }
}
