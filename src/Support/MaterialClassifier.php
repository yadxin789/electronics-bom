<?php

namespace ElectronicsBom\Support;

/**
 * 按名称 / 规格 / 封装 / MPN 里的关键词给导入物料猜一个物料分类。
 *
 * PCB、结构软件导出的清单只有 Comment、Description、Footprint，没有本厂分类；
 * 不猜的话所有器件都会落到该大类的第一个小类（电子料全进「贴片电阻」）。
 * 规则见 config/bom-material-rules.php，命中第一条即返回，命中不了返回 null。
 */
class MaterialClassifier
{
    /**
     * @param  array<int, string|null>  $parts  可参与匹配的文本（名称、规格、封装、MPN…）
     */
    public static function classify(string $bomCategory, array $parts): ?string
    {
        $rules = static::rules($bomCategory);

        if ($rules === []) {
            return null;
        }

        $haystack = trim(implode(' ', array_filter(array_map(
            static fn ($part): string => trim((string) $part),
            $parts
        ), static fn (string $part): bool => $part !== '')));

        if ($haystack === '') {
            return null;
        }

        foreach ($rules as $rule) {
            foreach ((array) ($rule['patterns'] ?? []) as $pattern) {
                if ($pattern === '') {
                    continue;
                }

                if (@preg_match('{'.$pattern.'}iu', $haystack) === 1) {
                    return (string) ($rule['path'] ?? '');
                }
            }
        }

        return null;
    }

    /**
     * @return array<int, array{path: string, patterns: array<int, string>}>
     */
    public static function rules(string $bomCategory): array
    {
        $rules = config('bom-material-rules.'.$bomCategory, []);

        return is_array($rules) ? $rules : [];
    }
}
