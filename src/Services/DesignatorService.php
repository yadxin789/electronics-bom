<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomItem;
use InvalidArgumentException;

/**
 * 位号校验（BOM-46）：多值解析、格式校验、同工程同层级唯一。
 */
class DesignatorService
{
    public const FORMAT = '/^[A-Za-z]+\d+$/';

    /**
     * 位号区间（如 C1-C24、R1~R10）展开，兼容 EDA/商城导出的区间写法。
     */
    public const RANGE = '/^([A-Za-z]+)(\d+)\s*[-~]\s*([A-Za-z]*)(\d+)$/';

    /**
     * @param array<int, mixed>|string|null $designators
     *
     * @return array<int, string>
     */
    public function normalize(array|string|null $designators): array
    {
        if ($designators === null || $designators === '') {
            return [];
        }

        $values = is_array($designators)
            ? $designators
            : (preg_split('/[,\s]+/', trim($designators)) ?: []);

        $normalized = [];

        foreach ($values as $value) {
            foreach ($this->expand((string) $value) as $designator) {
                if ($designator !== '' && ! in_array($designator, $normalized, true)) {
                    $normalized[] = $designator;
                }
            }
        }

        return $normalized;
    }

    /**
     * @return array<int, string>
     */
    protected function expand(string $value): array
    {
        $value = strtoupper(trim($value));

        if ($value === '') {
            return [];
        }

        if (preg_match(self::RANGE, $value, $matches) !== 1) {
            return [$value];
        }

        $prefix = $matches[1];
        $start = (int) $matches[2];
        $endPrefix = $matches[3] !== '' ? $matches[3] : $prefix;
        $end = (int) $matches[4];

        if ($endPrefix !== $prefix || $end < $start || $end - $start > 999) {
            return [$value];
        }

        $pad = strlen($matches[2]);
        $expanded = [];

        for ($index = $start; $index <= $end; $index++) {
            $expanded[] = $prefix.str_pad((string) $index, $pad, '0', STR_PAD_LEFT);
        }

        return $expanded;
    }

    /**
     * @param array<int, mixed>|string|null $designators
     *
     * @return array{valid: bool, normalized: array<int, string>, errors: array<int, string>}
     */
    public function validate(
        array|string|null $designators,
        ?int $projectId = null,
        ?int $parentId = null,
        ?int $excludeItemId = null
    ): array {
        $normalized = $this->normalize($designators);
        $errors = [];

        foreach ($normalized as $designator) {
            if (preg_match(self::FORMAT, $designator) !== 1) {
                $errors[] = "位号 {$designator} 格式无效。";
            }
        }

        foreach ($this->duplicates($normalized, $projectId, $parentId, $excludeItemId) as $designator) {
            $errors[] = "位号 {$designator} 在同工程同层级已存在。";
        }

        return [
            'valid' => $errors === [],
            'normalized' => $normalized,
            'errors' => $errors,
        ];
    }

    /**
     * @param array<int, mixed>|string|null $designators
     *
     * @return array{valid: bool, normalized: array<int, string>, errors: array<int, string>}
     */
    public function assertValid(
        array|string|null $designators,
        ?int $projectId = null,
        ?int $parentId = null,
        ?int $excludeItemId = null
    ): array {
        $result = $this->validate($designators, $projectId, $parentId, $excludeItemId);

        if (! $result['valid']) {
            throw new InvalidArgumentException(implode('；', $result['errors']));
        }

        return $result;
    }

    /**
     * @param array<int, string> $normalized
     *
     * @return array<int, string>
     */
    protected function duplicates(
        array $normalized,
        ?int $projectId,
        ?int $parentId,
        ?int $excludeItemId
    ): array {
        if ($normalized === [] || $projectId === null) {
            return [];
        }

        $query = BomItem::query()->where('project_id', $projectId);

        if ($parentId === null) {
            $query->whereNull('parent_id');
        } else {
            $query->where('parent_id', $parentId);
        }

        if ($excludeItemId !== null) {
            $query->where('id', '!=', $excludeItemId);
        }

        $used = [];

        foreach ($query->get(['id', 'designators']) as $item) {
            foreach ($this->normalize($item->designators) as $existing) {
                $used[$existing] = true;
            }
        }

        return array_values(array_filter(
            $normalized,
            fn (string $designator): bool => isset($used[$designator])
        ));
    }
}
