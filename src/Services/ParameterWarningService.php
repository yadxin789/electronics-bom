<?php

namespace ElectronicsBom\Services;

/**
 * 软告警服务（C06）：warnLow/warnHigh 越限标黄，允许备注后放行。
 */
class ParameterWarningService
{
    /**
     * @param array<string, mixed> $values  物料参数实际值，键为 fieldId
     * @param array<int, array>    $fields  DSL 字段定义
     * @param array<string, string> $notes  已填写的放行备注，键为 fieldId
     *
     * @return array<int, array{fieldId: string, message: string}>
     */
    public function evaluate(array $values, array $fields, array $notes = []): array
    {
        $warnings = [];

        foreach ($fields as $field) {
            $id = $field['fieldId'] ?? null;

            if (! is_string($id) || ! array_key_exists($id, $values) || ! is_numeric($values[$id])) {
                continue;
            }

            $value = (float) $values[$id];

            foreach (['warnLow', 'warnHigh'] as $key) {
                $threshold = $field[$key] ?? null;

                if (! is_numeric($threshold)) {
                    continue;
                }

                $breached = $key === 'warnLow'
                    ? $value < (float) $threshold
                    : $value > (float) $threshold;

                if (! $breached) {
                    continue;
                }

                if (isset($notes[$id]) && trim($notes[$id]) !== '') {
                    continue;
                }

                $warnings[] = [
                    'fieldId' => $id,
                    'message' => sprintf(
                        '%s = %s 超出%s阈值 %s（可备注后放行）',
                        $field['label'] ?? $id,
                        $values[$id],
                        $key === 'warnLow' ? '下限' : '上限',
                        $threshold
                    ),
                ];
            }
        }

        return $warnings;
    }
}
