<?php

namespace ElectronicsBom\Livewire\Concerns;

/**
 * Livewire 动态字段复用（C10）：切换品类时清空旧值，避免串字段。
 */
trait HasDynamicFields
{
    public array $fieldValues = [];

    public array $fieldDefinitions = [];

    /**
     * 切换品类：清空旧值，载入新品类字段并写入默认值。
     */
    public function switchCategory(string $categoryKey, array $fields): void
    {
        $this->fieldValues = [];
        $this->fieldDefinitions = $fields;

        foreach ($fields as $field) {
            $this->fieldValues[$field['fieldId']] = $field['type'] === 'select'
                ? ($field['enumValues'][0] ?? null)
                : null;
        }
    }

    /**
     * 对单个字段写入备注后放行软告警。
     */
    public function noteOverride(string $fieldId, string $note): void
    {
        $this->fieldValues['__notes'][$fieldId] = $note;
    }
}
