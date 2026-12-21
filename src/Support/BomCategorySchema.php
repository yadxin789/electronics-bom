<?php

namespace ElectronicsBom\Support;

use ElectronicsBom\Models\Material;

/**
 * 产品 BOM 六类子表的字段字典（读 config/bom-categories.php）。
 *
 * 一个电子产品的 BOM 由电子料 / 塑胶料 / 五金料 / 部件料 / 辅料 / 包装料六张
 * 独立表头的子表组成，靠同一个产品编号（项目号）关联。这里统一回答：
 * 每类有哪些列、列怎么取值、哪些可编辑、导入导出用哪些表头。
 */
class BomCategorySchema
{
    /** @var array<string, array<string, mixed>>|null */
    protected static ?array $cache = null;

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        if (static::$cache === null) {
            static::$cache = (array) config('bom-categories', []);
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

    public static function has(string $category): bool
    {
        return array_key_exists($category, static::all());
    }

    /**
     * @return array<string, mixed>
     */
    public static function get(string $category): array
    {
        $definition = static::all()[$category] ?? null;

        if ($definition === null) {
            throw new \InvalidArgumentException('未知的 BOM 子表：'.$category);
        }

        return $definition;
    }

    public static function label(string $category): string
    {
        return (string) (static::all()[$category]['label'] ?? $category);
    }

    public static function majorCode(string $category): ?string
    {
        return static::all()[$category]['major'] ?? null;
    }

    /**
     * 物料归类：按物料分类树的根节点编码映射到六类之一，未知时归电子料。
     */
    public static function fromMaterial(?Material $material): string
    {
        $path = (string) ($material?->category?->path ?? '');
        $major = strtoupper(explode('/', $path)[0] ?? '');

        return static::fromMajorCode($major) ?? 'electronic';
    }

    public static function fromMajorCode(?string $major): ?string
    {
        $major = strtoupper((string) $major);

        foreach (static::all() as $key => $definition) {
            if (strtoupper((string) ($definition['major'] ?? '')) === $major && $major !== '') {
                return $key;
            }
        }

        return null;
    }

    /**
     * 某一类的列定义（按配置顺序）。
     *
     * @return array<int, array<string, mixed>>
     */
    public static function fields(string $category): array
    {
        return (array) (static::all()[$category]['fields'] ?? []);
    }

    /**
     * 表头文字列表，导出与导入校验共用。
     *
     * @return array<int, string>
     */
    public static function headers(string $category): array
    {
        return array_map(static fn (array $field): string => (string) $field['label'], static::fields($category));
    }

    /**
     * 可编辑列：key => 字段定义。core 直接写列，attr 写 attrs JSON，material 写行级覆盖。
     *
     * @return array<string, array<string, mixed>>
     */
    public static function editableFields(string $category): array
    {
        $editable = [];

        foreach (static::fields($category) as $field) {
            if (($field['editable'] ?? false) === true) {
                $editable[(string) $field['key']] = $field;
            }
        }

        return $editable;
    }

    /**
     * 单个列定义；不存在时返回 null。
     *
     * @return array<string, mixed>|null
     */
    public static function field(string $category, string $key): ?array
    {
        foreach (static::fields($category) as $field) {
            if ((string) $field['key'] === $key) {
                return $field;
            }
        }

        return null;
    }

    /**
     * 该类子表用哪一套导入档案：电子料 eda，塑胶/五金 cad。
     */
    public static function importFamily(string $category): string
    {
        $family = (string) (static::all()[$category]['import_family'] ?? 'eda');

        return $family === 'cad' ? 'cad' : 'eda';
    }

    /**
     * @return array<int, string>
     */
    public static function optionsFor(string $category, string $field): array
    {
        foreach (static::fields($category) as $definition) {
            if ((string) $definition['key'] === $field) {
                return (array) ($definition['options'] ?? []);
            }
        }

        return [];
    }

    /**
     * 汇总所有类别里 attrs 用到的键，便于迁移与校验时判断"是不是自由字段"。
     *
     * @return array<int, string>
     */
    public static function attrKeys(string $category): array
    {
        $keys = [];

        foreach (static::fields($category) as $field) {
            if (($field['source'] ?? '') === 'attr') {
                $keys[] = (string) $field['key'];
            }
        }

        return $keys;
    }
}
