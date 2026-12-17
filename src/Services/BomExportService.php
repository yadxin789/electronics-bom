<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Support\FeatureGate;

/**
 * 导出（D15）：询价 / SMT / 层级展开 / 位号展开 / 成本明细。
 */
class BomExportService
{
    public function __construct(
        protected CostCalculator $cost,
        protected BomHierarchyService $hierarchy,
    ) {
    }

    /**
     * @return array<int, array<int, mixed>> 第一行为表头
     */
    public function rows(BomProject $project, string $type = 'quote', float $targetQty = 1): array
    {
        app(FeatureGate::class)->assertEnabled('excel_export');

        return match ($type) {
            'smt' => $this->smtRows($project),
            'flat' => $this->flatRows($project),
            'cost' => $this->costRows($project, $targetQty),
            default => $this->quoteRows($project, $targetQty),
        };
    }

    protected function baseRows(BomProject $project, bool $withCost): array
    {
        $header = $withCost
            ? ['层级', '位号', '料号', '名称', '封装', 'MPN', 'SPN', '数量', '单价', '小计', '备注']
            : ['层级', '位号', '料号', '名称', '封装', 'MPN', 'SPN', '数量', '备注'];

        $rows = [$header];

        foreach ($project->items()->with('material.mpns', 'material.supplierParts')->orderBy('sort_order')->get() as $item) {
            $material = $item->material;
            $row = [
                $this->hierarchy->pathFor($item),
                implode(',', $item->designators ?? []),
                $material?->part_number,
                $material?->name,
                $material?->package,
                $material?->mpns->pluck('mpn')->implode(' / '),
                $material?->supplierParts->pluck('spn')->implode(' / '),
                $item->quantity,
            ];

            if ($withCost) {
                $result = $this->cost->forItem($item, 1);
                $row[] = $result['unit_price_minor'] === null
                    ? '缺价'
                    : number_format($result['unit_price_minor'] / CostCalculator::SCALE, 4, '.', '');
                $row[] = $result['line_cost_minor'] === null
                    ? '缺价'
                    : number_format($result['line_cost_minor'] / CostCalculator::SCALE, 4, '.', '');
            }

            $row[] = $item->notes;
            $rows[] = $row;
        }

        return $rows;
    }

    protected function quoteRows(BomProject $project, float $targetQty): array
    {
        return $this->baseRows($project, true);
    }

    protected function costRows(BomProject $project, float $targetQty): array
    {
        return $this->baseRows($project, true);
    }

    protected function smtRows(BomProject $project): array
    {
        $rows = [['位号', '料号', '封装', '数量']];

        foreach ($project->items()->with('material')->get() as $item) {
            if ($item->hasFlag(BomItem::FLAG_HIDE_IN_QUOTE)) {
                continue;
            }
            $rows[] = [
                implode(',', $item->designators ?? []),
                $item->material?->part_number,
                $item->material?->package,
                $item->quantity,
            ];
        }

        return $rows;
    }

    protected function flatRows(BomProject $project): array
    {
        return $this->baseRows($project, false);
    }
}
