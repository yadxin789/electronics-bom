<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\Setting;
use InvalidArgumentException;
use Throwable;

/**
 * 系统设置（T605）：键值落库 + 启动时覆盖配置，改完下一次请求即生效。
 *
 * 只允许改白名单键，避免把任意 config 暴露给界面。
 */
class SettingService
{
    public const DEFAULTS = [
        'documents.max_mb' => 50,
        'documents.retention_days' => 30,
        'search.driver' => 'auto',
        'labels.default_template' => '70x50',
        'labels.copies' => 1,
        'labels.auto_print' => false,
        'features.alternates' => true,
        'features.ecn' => true,
        'features.specs' => true,
        'features.quotes' => true,
        'features.material_library' => true,
        'features.excel_export' => true,
    ];

    public const INTEGER_KEYS = ['documents.max_mb', 'documents.retention_days', 'labels.copies'];

    public const BOOLEAN_KEYS = [
        'labels.auto_print',
        'features.alternates',
        'features.ecn',
        'features.specs',
        'features.quotes',
        'features.material_library',
        'features.excel_export',
    ];

    public const DRIVERS = ['auto', 'fts', 'like'];

    public const LABEL_TEMPLATES = ['70x50', '50x30', '40x30'];

    /** @var array<string,mixed>|null */
    protected ?array $loaded = null;

    /**
     * @return array<string,mixed>
     */
    public function all(): array
    {
        return $this->loaded ??= array_merge(self::DEFAULTS, $this->read());
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return $all[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        if (! array_key_exists($key, self::DEFAULTS)) {
            throw new InvalidArgumentException("不允许修改设置项：{$key}");
        }

        $normalized = $this->normalize($key, $value);

        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => json_encode($normalized, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]
        );

        $this->loaded = null;
    }

    /**
     * @param  array<string,mixed>  $values
     * @return array<int,string> 实际写入的键
     */
    public function setMany(array $values): array
    {
        $saved = [];

        foreach ($values as $key => $value) {
            $this->set($key, $value);
            $saved[] = $key;
        }

        return $saved;
    }

    public function normalize(string $key, mixed $value): mixed
    {
        if (in_array($key, self::BOOLEAN_KEYS, true)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value;
        }

        if (in_array($key, self::INTEGER_KEYS, true)) {
            $int = (int) $value;

            if ($int < 1) {
                throw new InvalidArgumentException("设置项 {$key} 必须为正整数。");
            }

            if ($key === 'documents.max_mb' && $int > 512) {
                throw new InvalidArgumentException('单文件上限不能超过 512 MB。');
            }

            if ($key === 'labels.copies' && $int > 200) {
                throw new InvalidArgumentException('单次打印份数不能超过 200。');
            }

            return $int;
        }

        if ($key === 'search.driver') {
            if (! in_array($value, self::DRIVERS, true)) {
                throw new InvalidArgumentException('搜索驱动只能是 auto / fts / like。');
            }

            return $value;
        }

        if ($key === 'labels.default_template') {
            if (! in_array($value, self::LABEL_TEMPLATES, true)) {
                throw new InvalidArgumentException('标签规格只能是 70x50 / 50x30 / 40x30。');
            }

            return $value;
        }

        return $value;
    }

    /**
     * 把设置覆盖到运行时配置（Provider boot 调用）。
     */
    public function applyToConfig(): void
    {
        foreach ($this->all() as $key => $value) {
            if (str_starts_with($key, 'features.')) {
                config(['electronics-bom.'.$key => $value]);

                continue;
            }

            if ($key === 'documents.max_mb') {
                config(['electronics-bom.documents.max_bytes' => ((int) $value) * 1024 * 1024]);

                continue;
            }

            if ($key === 'labels.default_template' || $key === 'labels.copies' || $key === 'labels.auto_print') {
                config(['electronics-bom.'.$key => $value]);

                continue;
            }

            config(['electronics-bom.'.$key => $value]);
        }
    }

    public function flush(): void
    {
        $this->loaded = null;
    }

    /**
     * @return array<string,mixed>
     */
    protected function read(): array
    {
        try {
            return Setting::query()->pluck('value', 'key')
                ->map(function (?string $value): mixed {
                    return $value === null ? null : json_decode($value, true);
                })
                ->filter(fn ($value): bool => $value !== null)
                ->all();
        } catch (Throwable) {
            // 迁移未跑完或非安装环境：退回代码默认值
            return [];
        }
    }
}