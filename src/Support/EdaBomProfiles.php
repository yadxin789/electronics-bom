<?php

namespace ElectronicsBom\Support;

/**
 * EDA / PCB 与结构设计软件的 BOM 列名档案。
 *
 * - 电子料读 config/bom-eda-profiles.php（Altium / KiCad / OrCAD / PADS / 立创EDA / Xpedition）
 * - 塑胶料、五金料读 config/bom-cad-profiles.php（SolidWorks / Creo / NX / Inventor / CATIA / AutoCAD / FreeCAD）
 *
 * 两者的表头都是各家并集，导入时先用 signature 猜来源工具，再按该工具的
 * columns 把真实列名对到统一字段；对不上的列原样留给调用方存 extras。
 */
class EdaBomProfiles
{
    public const FAMILY_EDA = 'eda';

    public const FAMILY_CAD = 'cad';

    /** @var array<string, array<string, array<string, mixed>>> */
    protected static array $cache = [];

    /**
     * 某个子表该用哪一套档案：电子料 EDA，塑胶/五金结构 CAD。
     */
    public static function familyForCategory(string $category): string
    {
        return BomCategorySchema::importFamily($category);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(string $family = self::FAMILY_EDA): array
    {
        $family = $family === self::FAMILY_CAD ? self::FAMILY_CAD : self::FAMILY_EDA;

        if (! isset(static::$cache[$family])) {
            static::$cache[$family] = (array) config(
                $family === self::FAMILY_CAD ? 'bom-cad-profiles' : 'bom-eda-profiles',
                []
            );
        }

        return static::$cache[$family];
    }

    /**
     * @return array<int, string>
     */
    public static function keys(string $family = self::FAMILY_EDA): array
    {
        return array_keys(static::all($family));
    }

    public static function label(?string $tool, string $family = self::FAMILY_EDA): string
    {
        if ($tool === null || $tool === '') {
            return '未识别';
        }

        return (string) (static::all($family)[$tool]['label'] ?? $tool);
    }

    /**
     * 规范化列名：忽略大小写、空格、下划线、短横线、点、斜杠与括号。
     */
    public static function normalize(string $header): string
    {
        $header = mb_strtolower(trim($header));

        return (string) preg_replace('/[\s_\-\.,\/\\\\()（）\[\]{}"\']+/u', '', $header);
    }

    /**
     * 猜来源工具：按 signature 权重打分，最高且 > 0 的胜出；都为 0 时退回 generic。
     *
     * @param  array<int, string>  $headers
     * @return array{tool: string, label: string, score: int}
     */
    public static function detect(array $headers, string $family = self::FAMILY_EDA): array
    {
        $normalized = array_values(array_filter(array_map([static::class, 'normalize'], $headers)));

        $best = ['tool' => 'generic', 'label' => static::label('generic', $family), 'score' => 0];

        foreach (static::all($family) as $tool => $profile) {
            if ($tool === 'generic') {
                continue;
            }

            $score = 0;

            foreach ((array) ($profile['signature'] ?? []) as $needle => $weight) {
                if (in_array(static::normalize((string) $needle), $normalized, true)) {
                    $score += (int) $weight;
                }
            }

            if ($score > $best['score']) {
                $best = ['tool' => $tool, 'label' => (string) ($profile['label'] ?? $tool), 'score' => $score];
            }
        }

        if ($best['score'] === 0) {
            $best = ['tool' => 'generic', 'label' => static::label('generic', $family), 'score' => 0];
        }

        return $best;
    }

    /**
     * 把真实表头对到统一字段。
     *
     * @param  array<int, string>  $headers
     * @return array{mapping: array<string, string>, unmapped: array<int, string>, missing: array<int, string>}
     */
    public static function mapping(string $tool, array $headers, string $family = self::FAMILY_EDA): array
    {
        $profiles = static::all($family);
        $profile = $profiles[$tool] ?? ($profiles['generic'] ?? []);
        $columns = (array) ($profile['columns'] ?? []);

        $byNormalized = [];

        foreach ($headers as $header) {
            $normalized = static::normalize((string) $header);

            if ($normalized !== '' && ! isset($byNormalized[$normalized])) {
                $byNormalized[$normalized] = (string) $header;
            }
        }

        $mapping = [];
        $used = [];

        foreach ($columns as $key => $aliases) {
            foreach ((array) $aliases as $alias) {
                $normalized = static::normalize((string) $alias);

                if (isset($byNormalized[$normalized])) {
                    $mapping[(string) $key] = $byNormalized[$normalized];
                    $used[$byNormalized[$normalized]] = true;
                    break;
                }
            }
        }

        $unmapped = array_values(array_filter(
            array_map('strval', $headers),
            static fn (string $header): bool => $header !== '' && ! isset($used[$header])
        ));

        $missing = array_values(array_diff(array_keys($columns), array_keys($mapping)));

        return ['mapping' => $mapping, 'unmapped' => $unmapped, 'missing' => $missing];
    }

    /**
     * 某工具在某组表头下关键列是否齐全：
     * 电子料至少要认到位号 / 名称值 / 封装之一；结构件至少要认到零件号 / 名称 / 材料 / 规格之一。
     *
     * @param  array<string, string>  $mapping
     */
    public static function isUsable(array $mapping, string $family = self::FAMILY_EDA): bool
    {
        if ($family === self::FAMILY_CAD) {
            foreach (['part_number', 'name', 'material', 'spec'] as $key) {
                if (isset($mapping[$key])) {
                    return true;
                }
            }

            return false;
        }

        return isset($mapping['designator']) || isset($mapping['value']) || isset($mapping['footprint']);
    }
}
