<?php

namespace ElectronicsBom\Support;

use InvalidArgumentException;

/**
 * 功能开关门控（D19）：关闭后不注册、不写入。
 */
class FeatureGate
{
    public function enabled(string $feature): bool
    {
        return (bool) config('electronics-bom.features.'.$feature, false);
    }

    public function assertEnabled(string $feature): void
    {
        if (! $this->enabled($feature)) {
            throw new InvalidArgumentException("功能 {$feature} 已被配置关闭。");
        }
    }
}
