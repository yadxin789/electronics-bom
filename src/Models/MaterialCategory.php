<?php

namespace ElectronicsBom\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/**
 * 三级物料分类树：大类（HW/PL/EL/AS/PK/AX）→ 中类 → 小类。
 * path 形如 HW/03/01，用于快速取祖先与展示全名。
 */
class MaterialCategory extends BaseModel
{
    protected string $tableName = 'material_categories';

    public const LEVEL_MAJOR = 1;
    public const LEVEL_MIDDLE = 2;
    public const LEVEL_MINOR = 3;

    protected $casts = [
        'is_leaf' => 'boolean',
        'level' => 'integer',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('code');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'category_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $category): void {
            if (blank($category->code)) {
                throw new RuntimeException('分类编码不能为空');
            }

            if (! preg_match('/^[A-Z0-9]{2,8}$/', (string) $category->code)) {
                throw new RuntimeException('分类编码只能是 2–8 位大写字母或数字');
            }

            $parent = $category->parent_id ? static::query()->find($category->parent_id) : null;

            if ($category->parent_id && ! $parent) {
                throw new RuntimeException('上级分类不存在');
            }

            if ($parent && $parent->id === $category->id) {
                throw new RuntimeException('上级分类不能是自己');
            }

            $level = $parent ? $parent->level + 1 : 1;

            if ($level > self::LEVEL_MINOR) {
                throw new RuntimeException('分类最多支持三级');
            }

            $category->level = $level;
            $category->path = $parent ? trim($parent->path.'/'.$category->code, '/') : $category->code;

            $duplicated = static::query()
                ->where('path', $category->path)
                ->when($category->exists, fn (Builder $q) => $q->whereKeyNot($category->getKey()))
                ->exists();

            if ($duplicated) {
                throw new RuntimeException('同级下已存在编码为 '.$category->code.' 的分类');
            }
        });

        static::saved(function (self $category): void {
            $originalPath = (string) $category->getOriginal('path');

            if ($originalPath !== '' && $originalPath !== (string) $category->path) {
                static::refreshSubtree($category);
            }

            $parent = $category->parent_id ? static::query()->find($category->parent_id) : null;

            while ($parent) {
                if ($parent->is_leaf) {
                    $parent->is_leaf = false;
                    $parent->saveQuietly();
                }

                $parent = $parent->parent;
            }

            if ($category->is_leaf && $category->children()->exists()) {
                $category->is_leaf = false;
                $category->saveQuietly();
            }
        });

        static::deleting(function (self $category): void {
            if ($category->children()->exists()) {
                throw new RuntimeException('该分类下还有子分类，请先删除子分类');
            }

            if ($category->materials()->exists()) {
                throw new RuntimeException('该分类下还有物料，不能删除');
            }
        });
    }

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id')->orderBy('sort_order')->orderBy('code');
    }

    /**
     * 递归刷新子孙分类的 path 与 level（父级改编码或换父级时使用）。
     */
    protected static function refreshSubtree(self $node): void
    {
        foreach (static::query()->where('parent_id', $node->getKey())->get() as $child) {
            $child->path = trim($node->path.'/'.$child->code, '/');
            $child->level = $node->level + 1;
            $child->saveQuietly();

            static::refreshSubtree($child);
        }
    }

    public function scopeOfLevel(Builder $query, int $level): Builder
    {
        return $query->where('level', $level);
    }

    /**
     * 展示全名：五金类 / 紧固件 / 机丝。
     */
    public function fullName(): string
    {
        $names = [];
        $node = $this;

        while ($node) {
            array_unshift($names, (string) $node->name);
            $node = $node->parent;
        }

        return implode(' / ', array_filter($names));
    }

    /**
     * 编码所需的层级片段：大类码 + 中类码 + 小类码（缺失补 00）。
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public function codeSegments(): array
    {
        $codes = array_map(
            fn (string $code): string => strtoupper($code),
            array_values(array_filter(explode('/', (string) $this->path)))
        );

        return [
            $codes[0] ?? '',
            str_pad($codes[1] ?? '00', 2, '0', STR_PAD_LEFT),
            str_pad($codes[2] ?? '00', 2, '0', STR_PAD_LEFT),
        ];
    }

    /**
     * 流水号归属节点：中类（二级）；直接挂大类时归到大类自身。
     */
    public function sequenceOwner(): self
    {
        if ($this->level >= self::LEVEL_MIDDLE) {
            return $this->level === self::LEVEL_MINOR ? ($this->parent ?? $this) : $this;
        }

        return $this;
    }

    public function isValidForMaterial(): bool
    {
        return $this->level >= self::LEVEL_MIDDLE;
    }

    /**
     * 扁平选项：id => "五金类 / 紧固件 / 机丝"。
     *
     * @return array<int, string>
     */
    public static function options(): array
    {
        $options = [];

        $walk = function ($nodes, string $prefix) use (&$walk, &$options): void {
            foreach ($nodes as $node) {
                $label = $prefix === '' ? $node->name : $prefix.' / '.$node->name;
                $options[$node->id] = $label;

                if ($node->relationLoaded('children') ? $node->children->isNotEmpty() : $node->children()->exists()) {
                    $walk(
                        $node->relationLoaded('children') ? $node->children : $node->children()->get(),
                        $label
                    );
                }
            }
        };

        $walk(static::roots()->get(), '');

        return $options;
    }
}