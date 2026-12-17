<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\QuoteTier;
use Illuminate\Support\Collection;

/**
 * 阶梯价匹配（D01）：恰好等于 MOQ、跨档、未达最小档。
 */
class QuoteTierMatcher
{
    /**
     * @return array{tier: QuoteTier|null, below_moq: bool}
     */
    public function match(Collection $tiers, float $targetQty): array
    {
        if ($tiers->isEmpty()) {
            return ['tier' => null, 'below_moq' => false];
        }

        $sorted = $tiers->sortBy(fn (QuoteTier $tier): float => (float) $tier->moq)->values();

        $eligible = $sorted->filter(fn (QuoteTier $tier): bool => $targetQty >= (float) $tier->moq);

        if ($eligible->isNotEmpty()) {
            return ['tier' => $eligible->last(), 'below_moq' => false];
        }

        return ['tier' => $sorted->first(), 'below_moq' => true];
    }
}
