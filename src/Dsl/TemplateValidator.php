<?php

namespace ElectronicsBom\Dsl;

use JsonException;

/**
 * .bomtemplate 校验器（C01）：实现文档中 7 条加载校验规则。
 */
class TemplateValidator
{
    public const SCHEMA = 'https://example.com/ebom/dsl/template/v1.schema.json';

    /**
     * 校验 JSON 文本，返回带行号列号的错误数组。
     */
    public function validateJson(string $content): array
    {
        try {
            $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            [$line, $column] = $this->locateSyntaxError($content);

            return [sprintf(
                '第 %d 行第 %d 列附近：JSON 语法错误（%s）',
                $line,
                $column,
                $exception->getMessage()
            )];
        }

        return $this->validate($data);
    }

    /**
     * JsonException 在 PHP 8.3 不提供 JSON 文本中的行列号；此处做结构性扫描给出最近的可疑位置。
     *
     * @return array{0: int, 1: int}
     */
    protected function locateSyntaxError(string $content): array
    {
        $line = 1;
        $column = 1;
        $stringLine = 1;
        $stringColumn = 1;
        $inString = false;
        $escaped = false;
        $stack = [];
        $length = strlen($content);

        for ($index = 0; $index < $length; $index++) {
            $char = $content[$index];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($char === '\\') {
                    $escaped = true;
                } elseif ($char === '"') {
                    $inString = false;
                }

                $this->advancePosition($char, $line, $column);
                continue;
            }

            if ($char === '"') {
                $inString = true;
                $stringLine = $line;
                $stringColumn = $column;
            } elseif ($char === '{' || $char === '[') {
                $stack[] = ['line' => $line, 'column' => $column, 'char' => $char];
            } elseif ($char === '}' || $char === ']') {
                $expected = $char === '}' ? '{' : '[';
                $opening = array_pop($stack);

                if ($opening === null || $opening['char'] !== $expected) {
                    return [$line, $column];
                }
            } elseif (! ctype_space($char) && ! ctype_alnum($char)
                && ! in_array($char, [':', ',', '-', '+', '.'], true)) {
                return [$line, $column];
            }

            $this->advancePosition($char, $line, $column);
        }

        if ($inString) {
            return [$stringLine, $stringColumn];
        }

        if ($stack !== []) {
            $opening = end($stack);

            return [$opening['line'], $opening['column']];
        }

        return [1, 1];
    }

    protected function advancePosition(string $char, int &$line, int &$column): void
    {
        if ($char === "\n") {
            $line++;
            $column = 1;

            return;
        }

        $column++;
    }

    /**
     * 校验已解析的模板数组；$existingKeys 用于全局 categoryKey 唯一性。
     */
    public function validate(mixed $data, array $existingKeys = []): array
    {
        if (! is_array($data)) {
            return ['模板根节点必须是 JSON 对象。'];
        }

        $errors = [];

        if (($data['$schema'] ?? null) !== self::SCHEMA) {
            $errors[] = '$schema 不匹配，要求：'.self::SCHEMA;
        }

        foreach (['name', 'categoryKey', 'version', 'fields', 'meta'] as $key) {
            if (! array_key_exists($key, $data)) {
                $errors[] = "缺少必填顶层字段：{$key}";
            }
        }

        $categoryKey = $data['categoryKey'] ?? null;
        if (is_string($categoryKey) && in_array($categoryKey, $existingKeys, true)) {
            $errors[] = "categoryKey 全局重复：{$categoryKey}";
        }

        if (! preg_match('/^\d+\.\d+\.\d+$/', (string) ($data['version'] ?? ''))) {
            $errors[] = 'version 必须符合语义化版本 x.y.z。';
        }

        $fields = $data['fields'] ?? null;
        if (! is_array($fields)) {
            $errors[] = 'fields 必须是数组。';

            return $errors;
        }

        $seen = [];
        foreach ($fields as $index => $field) {
            $prefix = "fields[{$index}]";

            if (! is_array($field)) {
                $errors[] = "{$prefix} 必须是对象。";
                continue;
            }

            $fieldId = $field['fieldId'] ?? null;
            if (! is_string($fieldId) || $fieldId === '') {
                $errors[] = "{$prefix}.fieldId 不能为空。";
            } elseif (isset($seen[$fieldId])) {
                $errors[] = "{$prefix}.fieldId 重复：{$fieldId}";
            } else {
                $seen[$fieldId] = true;
            }

            $type = $field['type'] ?? null;
            if (! in_array($type, ['number', 'text', 'select'], true)) {
                $errors[] = "{$prefix}.type 非法：{$type}";
            }

            if ($type === 'select') {
                $enum = $field['enumValues'] ?? null;
                if (! is_array($enum) || $enum === []) {
                    $errors[] = "{$prefix}.enumValues 不能为空（select 类型必填）。";
                }
            }

            if (array_key_exists('min', $field) && array_key_exists('max', $field)
                && is_numeric($field['min']) && is_numeric($field['max'])
                && (float) $field['min'] > (float) $field['max']) {
                $errors[] = "{$prefix} min 不能大于 max。";
            }

            foreach (['warnLow', 'warnHigh'] as $warnKey) {
                if (! array_key_exists($warnKey, $field) || $field[$warnKey] === null || ! is_numeric($field[$warnKey])) {
                    continue;
                }

                if (array_key_exists('min', $field) && is_numeric($field['min'])
                    && (float) $field[$warnKey] < (float) $field['min']) {
                    $errors[] = "{$prefix}.{$warnKey} 小于 min。";
                }

                if (array_key_exists('max', $field) && is_numeric($field['max'])
                    && (float) $field[$warnKey] > (float) $field['max']) {
                    $errors[] = "{$prefix}.{$warnKey} 大于 max。";
                }
            }
        }

        return $errors;
    }
}
