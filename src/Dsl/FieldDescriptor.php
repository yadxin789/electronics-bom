<?php

namespace ElectronicsBom\Dsl;

/**
 * 把 DSL 字段定义转换为 Livewire 表单元数据与 Laravel 验证规则（C04）。
 */
class FieldDescriptor
{
    public function describe(array $field): array
    {
        return [
            'fieldId' => $field['fieldId'] ?? '',
            'label' => $field['label'] ?? ($field['fieldId'] ?? ''),
            'type' => $field['type'] ?? 'text',
            'unit' => $field['unit'] ?? null,
            'required' => (bool) ($field['required'] ?? false),
            'min' => $field['min'] ?? null,
            'max' => $field['max'] ?? null,
            'warnLow' => $field['warnLow'] ?? null,
            'warnHigh' => $field['warnHigh'] ?? null,
            'options' => $field['enumValues'] ?? [],
            'hint' => $field['hint'] ?? null,
        ];
    }

    public function describeAll(array $fields): array
    {
        return array_map(fn (array $field): array => $this->describe($field), $fields);
    }

    /**
     * 生成 Laravel 验证规则，例如 vds => required|numeric|min:0|max:2000。
     */
    public function rulesFor(array $fields): array
    {
        $rules = [];

        foreach ($fields as $field) {
            $id = $field['fieldId'] ?? null;

            if (! is_string($id) || $id === '') {
                continue;
            }

            $parts = [($field['required'] ?? false) ? 'required' : 'nullable'];

            $parts[] = match ($field['type'] ?? 'text') {
                'number' => 'numeric',
                'select' => 'string',
                default => 'string',
            };

            if (array_key_exists('min', $field) && $field['min'] !== null) {
                $parts[] = 'min:'.$field['min'];
            }

            if (array_key_exists('max', $field) && $field['max'] !== null) {
                $parts[] = 'max:'.$field['max'];
            }

            if (($field['type'] ?? '') === 'select' && is_array($field['enumValues'] ?? null)) {
                $parts[] = 'in:'.implode(',', $field['enumValues']);
            }

            $rules[$id] = implode('|', $parts);
        }

        return $rules;
    }
}
