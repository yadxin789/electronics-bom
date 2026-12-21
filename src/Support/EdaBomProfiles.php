<?php

namespace ElectronicsBom\Support;

/**
 * EDA / PCB 软件 BOM 列名档案（读 config/bom-eda-profiles.php）。
 *
 * 电子料表头是各家并集，导入时先用 signature 猜来源工具，再按该工具的
 * columns 把真实列名对到统一字段；对不上的列原样留给调用方存 extras。
 */
class EdaBomProfiles
{
    /** @var array<string, array<string, mixed>>|null */
    protected static ?array $cache = null;

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        if (static::$cache === null) {
            static::$cache = (array) config('bom-eda-profiles', []);
        }

        return static::$cache;
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(static::all());
    }

    public static function label(?string $tool): string
    {
        if ($tool === null || $tool === '') {
            return '未识别';
        }

        return (string) (static::all()[$tool]['label'] ?? $tool);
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
    public static function detect(array $headers): array
    {
        $normalized = array_values(array_filter(array_map([static::class, 'normalize'], $headers)));

        $best = ['tool' => 'generic', 'label' => static::label('generic'), 'score' => 0];

        foreach (static::all() as $tool => $profile) {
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
            $best = ['tool' => 'generic', 'label' => static::label('generic'), 'score' => 0];
        }

        return $best;
    }

    /**
     * 把真实表头对到统一字段。
     *
     * @param  array<int, string>  $headers
     * @return array{mapping: array<string, string>, unmapped: array<int, string>, missing: array<int, string>}
     */
    public static function mapping(string $tool, array $headers): array
    {
        $profile = static::all()[$tool] ?? static::all()['generic'] ?? [];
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
     * 某工具在某组表头下必填/关键列是否齐全（位号与名称/封装至少要有一个）。
     *
     * @param  array<string, string>  $mapping
     */
    public static function isUsable(array $mapping): bool
    {
        return isset($mapping['designator']) || isset($mapping['value']) || isset($mapping['footprint']);
    }
}
