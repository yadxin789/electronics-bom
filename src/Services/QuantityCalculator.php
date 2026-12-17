<?php

namespace ElectronicsBom\Services;

/**
 * 需求量计算（D02）：损耗 + 准备量 + 取整 + 裁切件数，整数域计算。
 */
class QuantityCalculator
{
    public function calculate(
        float $baseQty,
        float $assemblies = 1,
        float $attrition = 0,
        float $setupQty = 0,
        float $roundingMultiple = 1,
        ?float $pieceCount = null
    ): int {
        $raw = $baseQty * $assemblies * (1 + $attrition) + $setupQty;

        $step = $roundingMultiple > 0 ? $roundingMultiple : 1;
        $rounded = (int) (ceil($raw / $step) * $step);

        if ($pieceCount !== null && $pieceCount > 0) {
            $rounded = (int) (ceil($rounded / $pieceCount) * $pieceCount);
        }

        return $rounded;
    }
}
