<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\QuoteTier;

/**
 * 成本核算（D03）：整数域（1/10000 元）避免浮点漂移；缺价不计 0。
 */
class CostCalculator
{
    public const SCALE = 10000;

    public function __construct(
        protected QuoteTierMatcher $matcher,
        protected QuantityCalculator $quantity,
    ) {
    }

    /**
     * @return array{unit_price_minor: int|null, line_cost_minor: int|null, missing_price: bool, below_moq: bool}
     */
    public function forItem(BomItem $item, float $targetQty): array
    {
        if ($item->hasFlag(BomItem::FLAG_EXCLUDE_COST)) {
            return [
                'unit_price_minor' => 0,
                'line_cost_minor' => 0,
                'missing_price' => false,
                'below_moq' => false,
            ];
        }

        $tiers = $item->material?->quoteTiers ?? collect();
        $result = $this->matcher->match($tiers, $targetQty);
        $tier = $result['tier'];

        if (! $tier instanceof QuoteTier) {
            return [
                'unit_price_minor' => null,
                'line_cost_minor' => null,
                'missing_price' => true,
                'below_moq' => false,
            ];
        }

        $unitPriceMinor = (int) round((float) $tier->unit_price * self::SCALE);
        $qty = $this->quantity->calculate(
            (float) $item->quantity,
            1,
            (float) $item->attrition,
            (float) $item->setup_quantity,
            (float) $item->rounding_multiple,
            $item->piece_count !== null ? (float) $item->piece_count : null
        );

        return [
            'unit_price_minor' => $unitPriceMinor,
            'line_cost_minor' => $unitPriceMinor * $qty,
            'missing_price' => false,
            'below_moq' => $result['below_moq'],
        ];
    }

    /**
     * 整机成本：缺价物料单独计数，不按 0 计入。
     *
     * @return array{total_minor: int, missing_count: int, lines: array<int, array>}
     */
    public function total(BomProject $project, float $targetQty): array
    {
        $totalMinor = 0;
        $missingCount = 0;
        $lines = [];

        foreach ($project->items as $item) {
            $result = $this->forItem($item, $targetQty);
            $lines[$item->id] = $result;

            if ($result['missing_price']) {
                $missingCount++;
                continue;
            }

            $totalMinor += $result['line_cost_minor'] ?? 0;
        }

        return [
            'total_minor' => $totalMinor,
            'missing_count' => $missingCount,
            'lines' => $lines,
        ];
    }
}
