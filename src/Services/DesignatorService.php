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
            $designator = strtoupper(trim((string) $value));

            if ($designator !== '' && ! in_array($designator, $normalized, true)) {
                $normalized[] = $designator;
            }
        }

        return $normalized;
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
