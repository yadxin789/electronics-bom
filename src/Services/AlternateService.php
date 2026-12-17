<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\AlternateItem;
use ElectronicsBom\Models\Material;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * 替代料（D09）：优先级、限定条件、成本对比。
 */
class AlternateService
{
    public function forMaterial(Material $material): Collection
    {
        $group = $material->alternateGroup;

        if (! $group) {
            return collect();
        }

        return $group->items()->with('material')->orderByDesc('priority')->get();
    }

    public function assertValid(AlternateItem $item): void
    {
        if ($item->needsLimitationNote()) {
            throw new InvalidArgumentException('有限替代（limited）必须填写限制备注。');
        }
    }

    /**
     * @return array<int, array{alternate: AlternateItem, unit_price_minor: int|null}>
     */
    public function compareCost(Material $material, float $targetQty): array
    {
        $matcher = app(QuoteTierMatcher::class);

        return $this->forMaterial($material)->map(function (AlternateItem $alternate) use ($matcher, $targetQty): array {
            $result = $matcher->match($alternate->material?->quoteTiers ?? collect(), $targetQty);
            $tier = $result['tier'];

            return [
                'alternate' => $alternate,
                'unit_price_minor' => $tier ? (int) round((float) $tier->unit_price * CostCalculator::SCALE) : null,
            ];
        })->all();
    }
}
